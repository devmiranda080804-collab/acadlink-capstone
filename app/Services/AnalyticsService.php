<?php

namespace App\Services;

use App\Models\CollaborativeDocument;
use App\Models\CourseMaterial;
use App\Models\CourseOutcome;
use App\Models\CourseTopic;
use App\Models\Exam;
use App\Models\ProgramAssignment;
use App\Models\SharedResource;
use App\Models\Submission;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\BloomLevels;

// Real, data-driven implementations of the 4 "Instructional Reports and Analysis" reports
// (Objective 1.d) — replaces what was previously a static page with hardcoded Chart.js
// arrays. Every method takes an optional $program filter (null = every program, for
// Admin/Dean) and/or $facultyId (for a faculty member's own view), so one implementation
// backs the Faculty, Program Head, and Admin analytics pages.
class AnalyticsService
{
    // (1) Instructional Compliance Report — built entirely on the existing Submissions &
    // Deadline data (SubmissionRequirement + Submission), not a new concept.
    public function complianceReport(string|array|null $program = null, ?int $facultyId = null, ?string $schoolYear = null, ?string $semester = null): array
    {
        $requirements = SubmissionRequirement::when($program, fn($q) => $q->whereIn('program', (array) $program))
            ->when($schoolYear && $semester, fn($q) => self::inTerm($q, $schoolYear, $semester))
            ->with(['submissions' => fn($q) => $facultyId ? $q->where('faculty_id', $facultyId) : $q])
            ->get();

        $facultyCountByProgram = [];
        $facultyCount = function (string $prog) use (&$facultyCountByProgram) {
            return $facultyCountByProgram[$prog] ??= User::where('role', 'faculty')
                ->whereNull('archived_at')->inProgram($prog)->count();
        };

        // The instructors of every course in a term, loaded once per term (not once per course).
        $ownersByTerm = [];
        $ownersOf = function (int $courseId, string $sy, string $sem) use (&$ownersByTerm) {
            $ownersByTerm["$sy|$sem"] ??= ProgramAssignment::with('faculty:id,name')->where('school_year', $sy)->where('semester', $sem)
                ->get(['course_id', 'faculty_id'])->filter(fn ($a) => $a->faculty)->groupBy('course_id');

            return $ownersByTerm["$sy|$sem"]->get($courseId, collect());
        };

        $byType = [];
        $totalExpected = 0;
        $totalSubmitted = 0;
        $totalOnTime = 0;
        $totalLate = 0;
        $outstanding = [];
        $files = collect();
        $byRequirement = [];
        $missingByFaculty = [];

        foreach ($requirements as $req) {
            if ($req->per_course) {
                $faculty = $facultyId ? User::find($facultyId) : null;
                $courses = $req->courses($faculty);
                $sent = $req->submissions()->whereIn('course_id', $courses->pluck('id'))->get();
                $expectedCount = $courses->count();
                $submittedIds = $sent->pluck('course_id')->unique()->all();
                $onTimeCount = $sent->where('status', 'submitted')->count();
                $counted = $sent->unique('course_id');
            } else {
                $expectedCount = $facultyId ? 1 : $facultyCount($req->program);
                // Shared faculty count once for the group: their file for the same kind of
                // requirement in another of their programs counts here too (comment #27).
                $covered = $facultyId
                    ? ($req->submissions->isEmpty() && ($faculty = User::find($facultyId)) && ($c = $req->groupSubmissionFor($faculty)) ? collect([$c]) : collect())
                    : $req->coveringSubmissions()->values();
                $submittedIds = $req->submissions->pluck('faculty_id')->merge($covered->pluck('faculty_id'))->unique()->values()->all();
                $onTimeCount = $req->submissions->where('status', 'submitted')->count() + $covered->where('status', 'submitted')->count();
                $counted = collect($req->submissions->all())->concat($covered)->unique('faculty_id');
            }

            // The files counted as submitted, with the requirement each one counts for here.
            foreach ($counted as $file) {
                $files->push(['submission' => $file, 'requirement' => $req]);
            }

            $byType[$req->type] ??= ['expected' => 0, 'submitted' => 0, 'on_time' => 0];
            $byType[$req->type]['expected'] += $expectedCount;
            $byType[$req->type]['submitted'] += count($submittedIds);
            $byType[$req->type]['on_time'] += $onTimeCount;

            $totalExpected += $expectedCount;
            $totalSubmitted += count($submittedIds);
            $totalOnTime += min($onTimeCount, count($submittedIds));
            $totalLate += max(0, count($submittedIds) - $onTimeCount);

            $byRequirement[] = [
                'title'      => $req->title,
                'submitted'  => count($submittedIds),
                'expected'   => $expectedCount,
                'deadline'   => $req->deadline?->format('M d, Y'),
                'is_overdue' => $req->is_overdue,
            ];

            // Who has not submitted yet: one row per missing file, with the faculty member(s)
            // who owe it; also counted per faculty member for the Faculty Progress table.
            $row = fn ($faculty, $course) => [
                'faculty'     => $faculty,
                'course'      => $course,
                'requirement' => $req->title,
                'deadline'    => $req->deadline?->format('M d, Y'),
                'is_overdue'  => $req->is_overdue,
            ];
            if ($req->per_course) {
                foreach ($courses->whereNotIn('id', $submittedIds) as $course) {
                    $owners = $ownersOf($course->id, $req->termSchoolYear(), $req->termSemester());
                    foreach ($owners as $a) {
                        $missingByFaculty[$a->faculty_id] = ($missingByFaculty[$a->faculty_id] ?? 0) + 1;
                    }
                    $outstanding[] = $row($owners->map(fn ($a) => $a->faculty->name)->implode(', ') ?: 'No faculty assigned', $course->code . ' — ' . $course->title);
                }
            } else {
                $missingFaculty = User::where('role', 'faculty')->whereNull('archived_at')
                    ->when($facultyId, fn ($q) => $q->where('id', $facultyId), fn ($q) => $q->inProgram($req->program))
                    ->whereNotIn('id', $submittedIds)
                    ->get(['id', 'name']);
                foreach ($missingFaculty as $f) {
                    $missingByFaculty[$f->id] = ($missingByFaculty[$f->id] ?? 0) + 1;
                    $outstanding[] = $row($f->name, null);
                }
            }
        }

        return [
            'total_expected'  => $totalExpected,
            'total_submitted' => $totalSubmitted,
            'compliance_rate' => $totalExpected > 0 ? round($totalSubmitted / $totalExpected * 100, 1) : 0,
            'on_time_rate'    => $totalExpected > 0 ? round($totalOnTime / $totalExpected * 100, 1) : 0,
            'by_type'         => $byType,
            // On time + late + missing = expected: the Submission status chart.
            'status'          => ['on_time' => min($totalOnTime, $totalSubmitted), 'late' => $totalLate, 'missing' => max(0, $totalExpected - $totalSubmitted)],
            'outstanding'     => $outstanding,
            'files'           => $files,
            'by_requirement'  => $byRequirement,
            'missing_by_faculty' => $missingByFaculty,
        ];
    }

    // (2) Assessment Coverage Report — actual Bloom's-level item counts (from finalized
    // exams' real ExamQuestion.bloom_level, via Exam::tosBreakdown()) vs. each course's own
    // TOS target for the same grading period (via CourseTopic::targetBreakdown()).
    public function assessmentCoverageReport(string|array|null $program = null, ?int $facultyId = null, ?string $schoolYear = null, ?string $semester = null): array
    {
        $exams = Exam::where('status', 'finalized')
            ->when($schoolYear && $semester, fn($q) => $q->whereHas('programAssignment', fn($a) => $a->where('school_year', $schoolYear)->where('semester', $semester)))
            ->whereNotNull('target_items')
            ->with(['sections.questions.children', 'programAssignment.course'])
            ->when($facultyId, fn($q) => $q->where('faculty_id', $facultyId))
            ->when($program, fn($q) => $q->whereHas('programAssignment.course', fn($c) => $c->whereIn('program', (array) $program)))
            ->get();

        $actualByLevel = array_fill_keys(BloomLevels::LEVELS, 0);
        $targetByLevel = array_fill_keys(BloomLevels::LEVELS, 0);
        $perCourse = [];

        $questionTypes = [];
        foreach ($exams as $exam) {
            foreach ($exam->sections as $section) {
                foreach ($section->questions->whereNull('parent_id') as $q) {
                    $label = \App\Support\BloomLevels::TYPES[$q->type]['label'] ?? ucfirst(str_replace(['-', '_'], ' ', (string) $q->type));
                    $questionTypes[$label] = ($questionTypes[$label] ?? 0) + 1;
                }
            }
            $actual = $exam->tosBreakdown();
            foreach ($actual['topics'] as $topicData) {
                foreach ($topicData['bloom_breakdown'] as $level => $data) {
                    if (isset($actualByLevel[$level])) {
                        $actualByLevel[$level] += $data['count'];
                    }
                }
            }

            $courseId = $exam->programAssignment->course_id;
            $target = CourseTopic::targetBreakdown($courseId, $exam->grading_period, (int) $exam->target_items);
            foreach ($target['topics'] as $t) {
                foreach (BloomLevels::LEVELS as $level) {
                    $targetByLevel[$level] += $t['levels'][$level]['count'];
                }
            }

            $courseTitle = $exam->programAssignment->course->code ?? 'Unknown';
            $perCourse[$courseTitle] ??= ['actual' => 0, 'target' => 0];
            $perCourse[$courseTitle]['actual'] += $actual['total_items'];
            $perCourse[$courseTitle]['target'] += $target['total_items'];
        }

        return [
            'by_level' => collect(BloomLevels::LEVELS)->mapWithKeys(fn($l) => [$l => [
                'actual' => $actualByLevel[$l], 'target' => $targetByLevel[$l],
            ]])->all(),
            'per_course'     => $perCourse,
            'exams_analyzed' => $exams->count(),
            'question_types' => collect($questionTypes)->sortDesc()->all(),
        ];
    }

    // (3) Faculty Activity Summary — per faculty member for the term, the three parts the study
    // names: document submissions (required files still owed, from complianceReport), assessment
    // outputs (exams built and finalized) and course coordination activities (topics, course
    // materials, shared documents and Shared Library resources they added for their courses).
    // A summary for monitoring only, not a performance rating. $withRecords also returns the
    // coordination records behind each count ('records').
    public function facultyActivitySummary(string|array|null $program = null, ?int $facultyId = null, ?string $schoolYear = null, ?string $semester = null, array $missingByFaculty = [], bool $withRecords = false): array
    {
        $schoolYear ??= AcademicTerm::currentSchoolYear();
        $semester ??= AcademicTerm::currentSemester();

        $facultyQuery = User::where('role', 'faculty')->whereNull('archived_at')
            ->when($program, fn($q) => $q->inProgram($program))
            ->when($facultyId, fn($q) => $q->where('id', $facultyId));

        // One query per kind of record for everyone at once, so the page stays quick as the
        // number of faculty grows.
        $people = $facultyQuery->get(['id', 'name']);
        $ids = $people->pluck('id');
        $assignments = ProgramAssignment::where('school_year', $schoolYear)->where('semester', $semester)
            ->whereIn('faculty_id', $ids)->get(['id', 'course_id', 'faculty_id'])->groupBy('faculty_id');
        $allCourses = $assignments->flatten()->pluck('course_id')->unique();
        $exams = Exam::whereIn('program_assignment_id', $assignments->flatten()->pluck('id'))->get(['faculty_id', 'program_assignment_id', 'status']);
        $records = [
            'topics'    => CourseTopic::whereIn('course_id', $allCourses)->whereIn('created_by', $ids)->get($withRecords ? ['*'] : ['course_id', 'created_by']),
            'materials' => CourseMaterial::inTerm($schoolYear, $semester)->whereIn('course_id', $allCourses)->whereIn('uploaded_by', $ids)->get($withRecords ? ['*'] : ['course_id', 'uploaded_by']),
            'documents' => CollaborativeDocument::whereIn('course_id', $allCourses)->whereIn('created_by', $ids)->get($withRecords ? ['*'] : ['course_id', 'created_by']),
            'resources' => SharedResource::inTerm($schoolYear, $semester)->whereIn('shared_by', $ids)->get($withRecords ? ['*'] : ['shared_by']),
        ];
        $addedBy = ['topics' => 'created_by', 'materials' => 'uploaded_by', 'documents' => 'created_by', 'resources' => 'shared_by'];

        $rows = [];
        foreach ($people as $faculty) {
            $mine = $assignments->get($faculty->id, collect());
            $assignmentIds = $mine->pluck('id');
            $courseIds = $mine->pluck('course_id')->unique();
            $myExams = $exams->whereIn('program_assignment_id', $assignmentIds);
            // Records the faculty member added for the courses they teach this term.
            // Shared Library resources count whether or not they belong to a course.
            $own = collect($records)->map(fn ($list, $kind) => $list->where($addedBy[$kind], $faculty->id)
                ->when($kind !== 'resources', fn ($l) => $l->whereIn('course_id', $courseIds))->values());

            $row = [
                'faculty'         => $faculty->name,
                'courses'         => $courseIds->count(),
                'files_missing'   => $missingByFaculty[$faculty->id] ?? 0,
                'exams_created'   => $myExams->count(),
                'exams_finalized' => $myExams->where('status', 'finalized')->count(),
                'topics'          => $own['topics']->count(),
                'materials'       => $own['materials']->count(),
                'documents'       => $own['documents']->count(),
                'resources'       => $own['resources']->count(),
            ];
            $row['coordination'] = $row['topics'] + $row['materials'] + $row['documents'] + $row['resources'];
            $rows[] = $withRecords ? $row + ['records' => $own] : $row;
        }
        return ['school_year' => $schoolYear, 'semester' => $semester, 'faculty' => $rows];
    }

    // The instructional materials every section of a course works from, checked for the
    // Course Coordination Status Report. Keys are the checks, values their plain labels.
    const ALIGNMENT_CHECKS = [
        'syllabus' => 'Official Syllabus',
        'obtl'     => 'Official OBTL',
        'tos'      => 'Official TOS',
        'topics'   => 'Topics and Hours',
        'outcomes' => 'CO–PO Mapping',
    ];

    // (4) Course Coordination Status Report — courses taught by two or more faculty in the term,
    // and whether the instructional materials all their sections share are in place: the
    // official Syllabus, OBTL and TOS in the master folder (Course Oversight), the topics and
    // hours of every grading period, and every Course Outcome mapped to a Program Outcome. A
    // course is aligned when all are in place. Exams finalized per period are kept as detail.
    public function courseCoordinationStatusReport(string|array|null $program = null, ?string $schoolYear = null, ?string $semester = null, ?int $facultyId = null): array
    {
        $schoolYear ??= AcademicTerm::currentSchoolYear();
        $semester ??= AcademicTerm::currentSemester();

        $byCourse = ProgramAssignment::where('school_year', $schoolYear)
            ->where('semester', $semester)
            ->with(['course', 'faculty'])
            ->when($program, fn($q) => $q->whereHas('course', fn($c) => $c->whereIn('program', (array) $program)))
            ->get()
            ->groupBy('course_id')
            ->filter(fn ($group) => $group->count() > 1)
            ->when($facultyId, fn ($groups) => $groups->filter(fn ($group) => $group->contains('faculty_id', $facultyId)));

        $rows = [];
        $courseIds = $byCourse->keys();
        $materials = CourseMaterial::whereIn('course_id', $courseIds)->get(['course_id', 'type'])->groupBy('course_id');
        $topicPeriods = CourseTopic::whereIn('course_id', $courseIds)->where('hours', '>', 0)->get(['course_id', 'grading_period'])->groupBy('course_id');
        $outcomes = CourseOutcome::whereIn('course_id', $courseIds)->with('programOutcomes')->get()->groupBy('course_id');

        foreach ($byCourse as $courseId => $group) {
            $course = $group->first()->course;
            $types = $materials->get($courseId, collect())->pluck('type');
            $periods = $topicPeriods->get($courseId, collect())->pluck('grading_period')->unique();
            $cos = $outcomes->get($courseId, collect());

            $checks = [
                'syllabus' => $types->contains('syllabus'),
                'obtl'     => $types->contains('obtl'),
                'tos'      => $types->contains('tos'),
                'topics'   => collect(['Prelim', 'Midterm', 'Final'])->every(fn ($p) => $periods->contains($p)),
                'outcomes' => $cos->isNotEmpty() && $cos->every(fn ($co) => $co->programOutcomes->isNotEmpty()),
            ];

            $exams = [];
            foreach (['Prelim', 'Midterm', 'Final'] as $period) {
                $exams[$period] = Exam::whereIn('program_assignment_id', $group->pluck('id'))
                    ->where('grading_period', $period)->where('status', 'finalized')
                    ->distinct('program_assignment_id')->count('program_assignment_id');
            }

            $rows[] = [
                'course_id' => $courseId,
                'course'   => $course ? ($course->code . ' — ' . $course->title) : 'Unknown',
                'faculty'  => $group->pluck('faculty.name')->filter()->values()->all(),
                'sections' => $group->count(),
                'checks'   => $checks,
                'missing'  => collect($checks)->filter(fn ($ok) => !$ok)->keys()->map(fn ($k) => self::ALIGNMENT_CHECKS[$k])->values()->all(),
                'aligned'  => !in_array(false, $checks, true),
                'exams'    => $exams,
            ];
        }

        return [
            'school_year' => $schoolYear,
            'semester'    => $semester,
            'checks'      => self::ALIGNMENT_CHECKS,
            'courses'     => collect($rows)->sortBy('aligned')->values()->all(),
        ];
    }
    // Requirements of a term; older ones saved without a term follow the current term
    // (as on the Submissions and Course Filing pages).
    protected static function inTerm($query, string $schoolYear, string $semester)
    {
        $isCurrent = $schoolYear === AcademicTerm::currentSchoolYear() && $semester === AcademicTerm::currentSemester();

        return $query->where(function ($q) use ($schoolYear, $semester, $isCurrent) {
            $q->where(fn ($t) => $t->where('school_year', $schoolYear)->where('semester', $semester));
            if ($isCurrent) {
                $q->orWhereNull('school_year');
            }
        });
    }

    // Every exam built for the term's courses (the Exams Created and Exams Ready to Print tiles).
    public function termExams(string|array|null $program, ?int $facultyId, string $schoolYear, string $semester)
    {
        return Exam::whereHas('programAssignment', function ($a) use ($schoolYear, $semester, $program) {
            $a->where('school_year', $schoolYear)->where('semester', $semester)
                ->when($program, fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('program', (array) $program)));
        })
            ->when($facultyId, fn ($q) => $q->where('faculty_id', $facultyId));
    }

    // (5) Monthly trends for the term: files submitted on time vs late (Submissions and
    // Deadline), and exams created vs finalized (Exam Builder). Months run from the first
    // recorded activity of the term to its last (to this month for the current term).
    public function monthlyTrends(string|array|null $program, ?int $facultyId, string $schoolYear, string $semester): array
    {
        $requirementIds = self::inTerm(SubmissionRequirement::query(), $schoolYear, $semester)
            ->when($program, fn ($q) => $q->whereIn('program', (array) $program))
            ->pluck('id');
        $submissions = Submission::whereIn('requirement_id', $requirementIds)
            ->when($facultyId, fn ($q) => $q->where('faculty_id', $facultyId))
            ->get(['status', 'submitted_at', 'created_at']);

        $exams = $this->termExams($program, $facultyId, $schoolYear, $semester)
            ->get(['status', 'created_at', 'finalized_at']);

        $dates = collect()
            ->concat($submissions->map(fn ($s) => $s->submitted_at ?? $s->created_at)->all())
            ->concat($exams->pluck('created_at')->all())
            ->concat($exams->pluck('finalized_at')->all())
            ->filter();
        if ($dates->isEmpty()) {
            return ['months' => [], 'submitted_on_time' => [], 'submitted_late' => [], 'exams_created' => [], 'exams_finalized' => [], 'exam_total' => 0, 'exam_finalized_total' => 0];
        }

        $isCurrent = $schoolYear === AcademicTerm::currentSchoolYear() && $semester === AcademicTerm::currentSemester();
        $end = ($isCurrent ? now() : $dates->max())->copy()->startOfMonth();
        $start = $dates->min()->copy()->startOfMonth();
        // At least 4 months so a trend reads as one, at most 8 (a semester and its edges).
        if ($start->diffInMonths($end) < 3) {
            $start = $end->copy()->subMonths(3);
        }
        if ($start->diffInMonths($end) > 7) {
            $start = $end->copy()->subMonths(7);
        }

        $keys = [];
        for ($m = $start->copy(); $m <= $end; $m->addMonth()) {
            $keys[$m->format('Y-m')] = $m->format('M Y');
        }
        $count = function ($items, $dateOf) use ($keys) {
            $out = array_fill_keys(array_keys($keys), 0);
            foreach ($items as $item) {
                $d = $dateOf($item);
                if ($d && isset($out[$d->format('Y-m')])) {
                    $out[$d->format('Y-m')]++;
                }
            }
            return array_values($out);
        };

        return [
            'months'            => array_values($keys),
            'submitted_on_time' => $count($submissions->where('status', 'submitted'), fn ($s) => $s->submitted_at ?? $s->created_at),
            'submitted_late'    => $count($submissions->where('status', 'late'), fn ($s) => $s->submitted_at ?? $s->created_at),
            'exams_created'     => $count($exams, fn ($e) => $e->created_at),
            'exams_finalized'   => $count($exams->where('status', 'finalized'), fn ($e) => $e->finalized_at),
            'exam_total'           => $exams->count(),
            'exam_finalized_total' => $exams->where('status', 'finalized')->count(),
        ];
    }

    // (6) Course filing status for the term: every per-course requirement of every course
    // with an instructor, and where its file stands with the Secretary (Course Filing).
    // A course is fully filed when every one of its required files is validated.
    public function courseFilingStatus(string|array|null $program, ?int $facultyId, string $schoolYear, string $semester): array
    {
        $faculty = $facultyId ? User::find($facultyId) : null;
        $requirements = self::inTerm(SubmissionRequirement::where('per_course', true), $schoolYear, $semester)
            ->when($program, fn ($q) => $q->whereIn('program', (array) $program))
            ->get();

        $status = ['validated' => 0, 'pending' => 0, 'returned' => 0, 'missing' => 0];
        $courseDone = [];
        $perCourse = [];
        foreach ($requirements as $req) {
            $courses = $req->courses($faculty);
            $files = Submission::where('requirement_id', $req->id)->whereIn('course_id', $courses->pluck('id'))
                ->get(['course_id', 'filing_status'])->keyBy('course_id');
            foreach ($courses as $course) {
                $file = $files->get($course->id);
                $state = !$file ? 'missing' : ($file->filing_status ?: 'pending');
                $status[$state] = ($status[$state] ?? 0) + 1;
                $perCourse[$course->id] ??= ['course' => $course, 'validated' => 0, 'required' => 0];
                $perCourse[$course->id]['required']++;
                $perCourse[$course->id]['validated'] += $state === 'validated' ? 1 : 0;
                $courseDone[$course->id] = ($courseDone[$course->id] ?? true) && $state === 'validated';
            }
        }

        // As on the Course Filing page, a course also needs its OBE alignment: Course Outcomes
        // defined and every one mapped to a Program Outcome.
        $obe = CourseOutcome::whereIn('course_id', array_keys($courseDone))->with('programOutcomes')->get()->groupBy('course_id');
        foreach ($courseDone as $id => $done) {
            $cos = $obe->get($id, collect());
            $mapped = $cos->isNotEmpty() && $cos->every(fn ($co) => $co->programOutcomes->isNotEmpty());
            $courseDone[$id] = $done && $mapped;
            $perCourse[$id] += ['mapped' => $mapped, 'complete' => $courseDone[$id]];
        }

        return [
            'status'        => $status,
            'courses'       => count($courseDone),
            'courses_filed' => count(array_filter($courseDone)),
            'per_course'    => array_values($perCourse),
        ];
    }

    // Counts for the summary tiles: faculty, courses offered this term and shared courses
    // (taught by two or more faculty). For a faculty member: their own courses.
    public function termCounts(string|array|null $program, ?int $facultyId, string $schoolYear, string $semester): array
    {
        $assignments = ProgramAssignment::where('school_year', $schoolYear)->where('semester', $semester)
            ->when($program, fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('program', (array) $program)))
            ->get(['course_id', 'faculty_id']);
        $perCourse = $assignments->groupBy('course_id')->map->count();
        $mine = $facultyId ? $assignments->where('faculty_id', $facultyId)->pluck('course_id')->unique() : null;

        return [
            'faculty'          => $facultyId ? 1 : User::where('role', 'faculty')->whereNull('archived_at')->when($program, fn ($q) => $q->inProgram($program))->count(),
            'faculty_teaching' => $facultyId ? 1 : $assignments->pluck('faculty_id')->unique()->count(),
            'courses'          => $mine ? $mine->count() : $perCourse->count(),
            'shared_courses'   => $mine ? $perCourse->only($mine->all())->filter(fn ($n) => $n > 1)->count() : $perCourse->filter(fn ($n) => $n > 1)->count(),
        ];
    }
}
