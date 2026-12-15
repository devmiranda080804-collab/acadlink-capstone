<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Support\AcademicTerm;
use App\Support\DisplayTime;
use App\Support\FileLinks;
use Illuminate\Http\Request;

// The list behind each summary tile of the Analytics page, for the Dean, Program Head and
// Faculty. The records come from the same AnalyticsService reports as the tiles, so a list
// always matches the number that was clicked.
class AnalyticsListController extends Controller
{
    // list => [title, description, the role's own page for these records: role => [permission, label, path]]
    const SUBMISSION_PAGES = [
        'faculty'      => ['submissions', 'Open Submissions and Deadline', '/faculty/submissions'],
        'program_head' => ['submissions', 'Open Submissions and Deadline', '/program-head/submissions'],
    ];

    const EXAM_PAGES = ['faculty' => ['exam-generator', 'Open Assessment Generator', '/faculty/exam-generator']];

    const COURSE_PAGES = [
        'faculty'      => ['course-coordination', 'Open Course Coordination', '/faculty/course-coordination'],
        'program_head' => ['course-oversight', 'Open Course Oversight', '/program-head/course-oversight'],
    ];

    const LISTS = [
        'required-files'          => ['Required Files', 'Every file that must be sent this term.', self::SUBMISSION_PAGES],
        'files-submitted'         => ['Files Submitted', 'Required files already sent this term.', self::SUBMISSION_PAGES],
        'not-yet-submitted'       => ['Not Yet Submitted', 'Required files still to be sent this term.', self::SUBMISSION_PAGES],
        'complete-courses'        => ['Courses with Complete Files', 'A course is complete when the Secretary validated all its files and every Course Outcome is mapped to a Program Outcome.', self::COURSE_PAGES],
        'exams-created'           => ['Exams Created', 'Every exam built this term, newest first.', self::EXAM_PAGES],
        'exams-ready'             => ['Exams Ready to Print', 'Exams already finalized this term, newest first.', self::EXAM_PAGES],
        'coordination-activities' => ['Coordination Activities', 'Topics, materials and shared files added this term, newest first.', self::COURSE_PAGES],
        'shared-courses'          => ['Shared Courses Aligned', 'Courses taught by two or more faculty. A course is aligned when every shared item is in place.', self::COURSE_PAGES],
    ];

    public function show(Request $request, AnalyticsService $analytics, string $list)
    {
        $user = $request->user();
        $facultyId = $user->role === 'faculty' ? $user->id : null;
        // The same programs each role's Analytics page covers.
        $program = match ($user->role) {
            'faculty'      => $user->programCodes(),
            'program_head' => $user->program,
            default        => $request->query('program') ?: null,
        };
        $schoolYear = $request->query('school_year') ?: AcademicTerm::currentSchoolYear();
        $semester = $request->query('semester') ?: AcademicTerm::currentSemester();
        $scope = [$program, $facultyId, $schoolYear, $semester];

        [$columns, $rows] = match ($list) {
            'required-files', 'files-submitted', 'not-yet-submitted' => $this->files($analytics->complianceReport(...$scope), $list),
            'complete-courses' => $this->completeCourses($analytics->courseFilingStatus(...$scope)),
            'exams-created', 'exams-ready' => $this->exams($analytics->termExams(...$scope), $list === 'exams-ready'),
            'coordination-activities' => $this->activities($analytics->facultyActivitySummary($program, $facultyId, $schoolYear, $semester, [], true)),
            'shared-courses' => $this->sharedCourses($analytics->courseCoordinationStatusReport($program, $schoolYear, $semester, $facultyId)),
        };

        [$title, $description, $pages] = self::LISTS[$list];

        return view('partials.analytics.list', [
            'title'       => $title,
            'description' => $description,
            'page'        => $pages[$user->role] ?? null,
            'columns'     => $columns,
            'rows'        => $rows,
            'schoolYear'  => $schoolYear,
            'semester'    => $semester,
            'program'     => $user->role === 'faculty' ? null : $program,
            'backUrl'     => url(str_replace('_', '-', $user->role) . '/analytics') . '?' . http_build_query(array_filter([
                'program'     => $user->role === 'admin' ? $program : null,
                'school_year' => $schoolYear,
                'semester'    => $semester,
            ])),
        ]);
    }

    // A cell is plain text, or ['text' =>, 'url' =>] for a link, or ['text' =>, 'tone' =>] for a status.

    protected function files(array $report, string $list): array
    {
        $rows = collect();

        if ($list !== 'files-submitted') {
            foreach (collect($report['outstanding'])->sortByDesc('is_overdue') as $r) {
                $rows->push([$r['requirement'], $r['course'] ?? '—', $r['faculty'], $r['deadline'] ?? '—',
                    $r['is_overdue'] ? ['text' => 'Overdue', 'tone' => 'bad'] : ['text' => 'Not yet submitted', 'tone' => 'warn'], '—']);
            }
        }
        if ($list !== 'not-yet-submitted') {
            $files = $report['files'];
            (new \Illuminate\Database\Eloquent\Collection($files->pluck('submission')->all()))->loadMissing(['faculty', 'course']);
            foreach ($files->sortByDesc(fn ($f) => $f['submission']->submitted_at) as $f) {
                $s = $f['submission'];
                $rows->push([$f['requirement']->title, $s->course ? $s->course->code . ' — ' . $s->course->title : '—', $s->faculty->name ?? '—',
                    $f['requirement']->deadline?->format('M d, Y') ?? '—',
                    $s->status === 'late' ? ['text' => 'Submitted late', 'tone' => 'warn'] : ['text' => 'Submitted on time', 'tone' => 'ok'],
                    ['text' => $s->file_name ?: 'View file', 'url' => FileLinks::view('submission', $s->id)]]);
            }
        }

        return [['Requirement', 'Course', 'Faculty', 'Deadline', 'Status', 'File'], $rows];
    }

    protected function completeCourses(array $report): array
    {
        $rows = collect($report['per_course'])->sortBy(fn ($r) => [$r['complete'] ? 0 : 1, $r['course']->code])->map(fn ($r) => [
            $this->course($r['course']->id, $r['course']->code . ' — ' . $r['course']->title, $r['course']->program),
            $r['validated'] . ' of ' . $r['required'],
            $r['mapped'] ? 'Complete' : 'Not yet complete',
            $r['complete'] ? ['text' => 'Complete', 'tone' => 'ok'] : ['text' => 'Not yet complete', 'tone' => 'warn'],
        ]);

        return [['Course', 'Files validated', 'CO–PO Mapping', 'Status'], $rows];
    }

    protected function exams($query, bool $readyOnly): array
    {
        // Faculty open their own exam in the Assessment Generator; the Dean and Program Head
        // open it for viewing only (ExamViewController).
        $role = auth()->user()->role;
        $open = fn ($exam) => $role === 'faculty'
            ? url('/faculty/exam-generator?exam=' . $exam->id)
            : url(str_replace('_', '-', $role) . '/analytics/exams/' . $exam->id);
        $rows = $query->when($readyOnly, fn ($q) => $q->where('status', 'finalized'))
            ->with(['programAssignment.course', 'faculty'])->latest()->get()
            ->map(fn ($exam) => [
                ['text' => $exam->title, 'url' => $open($exam)],
                $exam->programAssignment?->course ? $exam->programAssignment->course->code . ' — ' . $exam->programAssignment->course->title : '—',
                $exam->grading_period,
                $exam->faculty->name ?? '—',
                DisplayTime::format($exam->created_at),
                $exam->isFinalized() ? ['text' => 'Ready to print', 'tone' => 'ok'] : ['text' => 'Not yet finalized', 'tone' => 'warn'],
            ]);

        return [['Exam', 'Course', 'Period', 'Faculty', 'Created', 'Status'], $rows];
    }

    protected function activities(array $report): array
    {
        $kinds = ['topics' => 'Topic and hours', 'materials' => 'Course material', 'documents' => 'Shared document', 'resources' => 'Shared Library resource'];
        $source = ['topics' => 'topic', 'materials' => 'material', 'resources' => 'shared'];
        $user = auth()->user();
        $rows = collect();

        foreach ($report['faculty'] as $person) {
            foreach ($person['records'] as $kind => $records) {
                foreach ($records->loadMissing('course') as $r) {
                    $program = $kind === 'resources' ? $r->program : $r->course?->program;
                    $hasFile = isset($source[$kind]) && ($kind !== 'topics' || $r->module_path);
                    $name = $kind === 'topics' ? $r->topic : $r->title;
                    $rows->push(['at' => $r->created_at, 'cells' => [
                        // The file viewer opens only files of the user's own programs.
                        $hasFile && ($user->role === 'admin' || ($program && $user->belongsToProgram($program)))
                            ? ['text' => $name, 'url' => FileLinks::view($source[$kind], $r->id)] : $name,
                        $kinds[$kind],
                        $r->course ? $this->course($r->course->id, $r->course->code . ' — ' . $r->course->title, $r->course->program) : 'Whole program',
                        $person['faculty'],
                        DisplayTime::format($r->created_at),
                    ]]);
                }
            }
        }

        return [['Added', 'Kind', 'Course', 'Faculty', 'Date'], $rows->sortByDesc('at')->pluck('cells')];
    }

    protected function sharedCourses(array $report): array
    {
        $rows = collect($report['courses'])->sortByDesc('aligned')->map(fn ($r) => [
            $this->course($r['course_id'], $r['course'], auth()->user()->program),
            implode(', ', $r['faculty']),
            $r['aligned'] ? 'None' : implode(', ', $r['missing']),
            $r['aligned'] ? ['text' => 'Aligned', 'tone' => 'ok'] : ['text' => 'Not yet aligned', 'tone' => 'warn'],
        ]);

        return [['Course', 'Faculty', 'Still missing', 'Status'], $rows];
    }

    // A course links to the page where the signed-in role works on it; the Dean has none.
    protected function course(int $id, string $label, ?string $program): array|string
    {
        $user = auth()->user();
        $page = self::COURSE_PAGES[$user->role] ?? null;
        if (!$page || ($user->role === 'program_head' && $program !== $user->program)) {
            return $label;
        }

        return ['text' => $label, 'url' => url($page[2]) . '?course_id=' . $id];
    }
}
