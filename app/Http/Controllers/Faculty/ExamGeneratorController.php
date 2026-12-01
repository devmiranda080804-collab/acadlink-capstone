<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\CourseTopic;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\ExamSection;
use App\Models\ProgramAssignment;
use App\Models\Tos;
use App\Models\TosTopic;
use App\Services\ExamDocumentBuilder;
use App\Services\PrintPreview;
use App\Services\QuestionGeneratorService;
use App\Services\TosDocumentBuilder;
use App\Support\AcademicTerm;
use App\Support\BloomLevels;
use App\Support\ExamPrintOptions;
use App\Support\QuestionSimilarity;
use App\Support\TestParts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpWord\IOFactory;

class ExamGeneratorController extends Controller
{
    public function index()
    {
        $facultyId = auth()->id();

        // Courses this faculty is assigned to teach this term — the "Subject" choices in the builder
        $assignments = ProgramAssignment::with('course')
            ->where('faculty_id', $facultyId)
            ->where('school_year', AcademicTerm::currentSchoolYear())
            ->where('semester', AcademicTerm::currentSemester())
            ->get();

        $exams = Exam::with('programAssignment.course')
            ->where('faculty_id', $facultyId)
            ->latest()
            ->get();

        // OBTL topics for every assigned course, grouped by grading period — embedded
        // so the TOS Generator / Exam Builder can populate their Topic dropdowns without
        // extra round trips. Keyed by program_assignment_id since that's what the
        // Subject dropdown selects.
        $topicsByAssignment = $assignments->mapWithKeys(function ($assignment) {
            $topics = CourseTopic::where('course_id', $assignment->course_id)
                ->orderBy('order')
                ->get()
                ->groupBy('grading_period')
                ->map(fn($group) => $group->map(fn($t) => [
                    'id' => $t->id, 'topic' => $t->topic, 'hours' => $t->hours,
                    // Lets the AI Generate modal warn immediately if a topic has nothing
                    // for the AI to read from, instead of only failing after submit.
                    'has_content' => (bool) ($t->notes || $t->module_path),
                ])->values());

            return [$assignment->id => $topics];
        });

        // Which grading periods already have a persisted TOS, per assignment — lets
        // the New Exam modal warn upfront (before submit) that a subject + grading
        // period combo needs its TOS generated first, instead of only failing after
        // the faculty member clicks Create.
        $tosByAssignment = $assignments->mapWithKeys(function ($assignment) {
            $periods = Tos::where('program_assignment_id', $assignment->id)
                ->pluck('grading_period');

            return [$assignment->id => $periods];
        });

        // Exams a co-instructor made for a course this faculty also teaches this term:
        // their TOS can be viewed and downloaded here, so it isn't made twice.
        $sharedExams = Exam::with(['programAssignment.course', 'faculty'])
            ->where('faculty_id', '!=', $facultyId)
            ->whereHas('programAssignment', fn ($q) => $q
                ->whereIn('course_id', $assignments->pluck('course_id'))
                ->where('school_year', AcademicTerm::currentSchoolYear())
                ->where('semester', AcademicTerm::currentSemester()))
            ->orderBy('grading_period')
            ->latest()
            ->get();

        $sharedExamsData = $sharedExams->map(fn ($e) => [
            'id'        => $e->id,
            'course_id' => $e->programAssignment->course_id,
            'period'    => $e->grading_period,
            'title'     => $e->title,
            'by'        => $e->faculty->name ?? 'A co-instructor',
            'finalized' => $e->isFinalized(),
        ])->values();

        return view('faculty.exam-generator', compact('assignments', 'exams', 'topicsByAssignment', 'tosByAssignment', 'sharedExams', 'sharedExamsData'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'program_assignment_id' => 'required|exists:program_assignments,id',
            'title'                 => 'required|string|max:255',
            'grading_period'        => 'required|in:Prelim,Midterm,Final',
            'duration_minutes'      => 'nullable|integer|min:1',
            'target_items'          => 'nullable|integer|min:1',
            'on_existing_draft'     => 'nullable|in:continue,replace',
        ]);

        // Faculty can only build exams for courses actually assigned to them
        $assignment = ProgramAssignment::where('id', $request->program_assignment_id)
            ->where('faculty_id', auth()->id())
            ->firstOrFail();

        // The exam's own content (topics, item counts, Bloom's level
        // breakdown) is supposed to be built FROM the TOS, not the other way
        // around — so the TOS for this subject + grading period must already
        // exist (Generate TOS in the TOS Generator tab) before an exam can start.
        $tos = Tos::where('program_assignment_id', $assignment->id)
            ->where('grading_period', $request->grading_period)
            ->first();

        abort_unless((bool) $tos, 422, 'Generate the Table of Specifications (TOS) for this subject and grading period first — the exam is built from it.');

        // A faculty member should only ever have one unfinished (draft) exam
        // per subject + grading period at a time — without this, clicking
        // "+ New Exam" again (or a double-click) silently piles up empty
        // duplicate drafts instead of resuming the one already started.
        $existingDraft = Exam::where('program_assignment_id', $assignment->id)
            ->where('faculty_id', auth()->id())
            ->where('grading_period', $request->grading_period)
            ->where('status', 'draft')
            ->first();

        // A TOS that no longer matches the draft is the instructor's call: keep working on
        // the draft, or delete it and start over from the new TOS.
        $targetItems = (int) ($request->target_items ?: $tos->total_items);
        $tests = count($tos->parts ?? []);
        $choice = $request->on_existing_draft;
        $replaceDraft = false;

        if ($existingDraft) {
            $draftTests = $existingDraft->sections()->count();
            $draftItems = (int) ($existingDraft->target_items ?: $targetItems);

            if ($draftItems === $targetItems && $draftTests === $tests) {
                return response()->json($existingDraft->load('programAssignment.course'), 200);
            }

            if (!$choice) {
                $existingDraft->load('sections.questions.children');
                $untagged = 0;
                $counts = [];
                foreach ($existingDraft->sections as $section) {
                    Exam::tallyTopics($section->questions, $counts, $untagged);
                }
                $added = array_sum($counts) + $untagged;

                return response()->json([
                    'message'        => 'You already have a draft for this subject and grading period.',
                    'draft_conflict' => [
                        'id'        => $existingDraft->id,
                        'title'     => $existingDraft->title,
                        'items'     => $draftItems,
                        'tests'     => $draftTests,
                        'questions' => $added,
                        'new_items' => $targetItems,
                        'new_tests' => $tests,
                    ],
                ], 409);
            }

            if ($choice === 'continue') {
                $breakdown = CourseTopic::targetBreakdown($assignment->course_id, $request->grading_period, $draftItems);
                $breakdown['parts'] = TestParts::forCount(max(1, min($draftTests, count(TestParts::ROMAN))));
                $this->persistTos($assignment, $request->grading_period, $breakdown);

                return response()->json($existingDraft->load('programAssignment.course'), 200);
            }

            $replaceDraft = true;
        }

        // A test with no items would become an empty "Test IV" on the exam.
        $emptyTests = collect($tos->parts ?? [])->filter(fn($part) => isset($part['items']) && (int) $part['items'] === 0);
        abort_if($emptyTests->isNotEmpty(), 422, $emptyTests->map(fn($p) => 'Test ' . $p['roman'])->implode(', ')
            . ($emptyTests->count() === 1 ? ' has' : ' have') . ' no items in the TOS. In the TOS Generator, choose fewer tests or more items, then click Generate TOS again.');

        $exam = DB::transaction(function () use ($request, $assignment, $tos, $targetItems, $existingDraft, $replaceDraft) {
            if ($replaceDraft) {
                $existingDraft->delete();
            }

            $exam = Exam::create([
                'program_assignment_id' => $assignment->id,
                'faculty_id'            => auth()->id(),
                'title'                 => $request->title,
                'grading_period'        => $request->grading_period,
                'duration_minutes'      => $request->duration_minutes,
                // Left blank, it follows the TOS — so TOS Progress and the count checks always
                // have a target to measure against.
                'target_items'          => $targetItems,
            ]);

            // One section per test in the TOS, so the exam starts with the same structure.
            foreach ($tos->parts ?? [] as $i => $part) {
                $exam->sections()->create([
                    'title'        => TestParts::sectionTitle($part),
                    'instructions' => \App\Support\DocumentLayouts::directions($part['type'] ?? null),
                    'order'        => $i,
                ]);
            }

            // Link this exam to its originating TOS, if one was generated for the same
            // program assignment + grading period and isn't already linked to another exam.
            Tos::where('program_assignment_id', $assignment->id)
                ->where('grading_period', $request->grading_period)
                ->whereNull('exam_id')
                ->update(['exam_id' => $exam->id]);

            return $exam;
        });

        return response()->json($exam->load('programAssignment.course'), 201);
    }

    public function show(Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);

        $exam->load(['sections.questions.children', 'programAssignment.course']);

        // Older exams created without a target take their TOS's total, so TOS Progress shows.
        if (!$exam->target_items) {
            $tosTotal = Tos::where('program_assignment_id', $exam->program_assignment_id)
                ->where('grading_period', $exam->grading_period)
                ->value('total_items');
            if ($tosTotal) {
                $exam->update(['target_items' => $tosTotal]);
            }
        }

        return response()->json($exam);
    }

    public function update(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        // Finalizing marks the exam ready for printing/export — it no longer locks out
        // further edits, so faculty can still fix things afterward.

        $request->validate([
            'title'                        => 'required|string|max:255',
            'duration_minutes'             => 'nullable|integer|min:1',
            'restart_numbering'            => 'nullable|boolean',
            'sections'                     => 'array',
            'sections.*.title'             => 'required|string|max:255',
            'sections.*.instructions'      => 'nullable|string',
            'sections.*.questions'         => 'array',
            'sections.*.questions.*.type'          => ['required', Rule::in(array_keys(BloomLevels::TYPES))],
            'sections.*.questions.*.topic'         => 'nullable|string|max:255',
            'sections.*.questions.*.question_text' => 'required|string',
            'sections.*.questions.*.points'        => 'required|integer|min:1',
            'sections.*.questions.*.options'       => 'nullable|array',
            'sections.*.questions.*.bloom_level'   => ['nullable', Rule::in(BloomLevels::LEVELS)],
            'sections.*.questions.*.children'      => 'array',
            'sections.*.questions.*.bank_archived_at' => 'nullable|date',
            // Archived questions: out of the exam (no TOS count, not printed) but kept.
            'archived'                     => 'nullable|array|max:500',
            'archived.*.type'              => ['required', Rule::in(array_keys(BloomLevels::TYPES))],
            'archived.*.question_text'     => 'required|string',
            'archived.*.from_section'      => 'nullable|string|max:255',
            'archived.*.archived_at'       => 'nullable|date',
        ]);

        // No topic may get more items than its TOS sets (a draft can still be short).
        $counts = [];
        $untagged = 0;
        foreach ($request->input('sections', []) as $sectionData) {
            Exam::tallyTopics($sectionData['questions'] ?? [], $counts, $untagged);
        }
        $issues = $exam->tosCountIssues($counts, $untagged, false);
        if (!empty($issues)) {
            return response()->json(['message' => "The exam doesn't match its TOS:\n" . implode("\n", $issues)], 422);
        }

        // The same question twice is never allowed (nearly-same is only flagged in the builder).
        $restart = $request->has('restart_numbering') ? $request->boolean('restart_numbering') : (bool) $exam->restart_numbering;
        $duplicates = QuestionSimilarity::exactDuplicateIssues(QuestionSimilarity::examItems($request->input('sections', []), $restart));
        if (!empty($duplicates)) {
            return response()->json(['message' => "The exam has repeated questions:\n" . implode("\n", $duplicates)], 422);
        }

        DB::transaction(function () use ($request, $exam, $restart) {
            $exam->update([
                'title'             => $request->title,
                'duration_minutes'  => $request->duration_minutes,
                'restart_numbering' => $restart,
            ]);
            if ($request->has('archived')) {
                $exam->update(['archived_questions' => array_map(fn ($q) => $this->archivedItem((array) $q), array_values($request->input('archived') ?? [])) ?: null]);
            }

            // Sections/questions are replaced wholesale on every save — the builder
            // always sends its full in-memory structure, there's no partial-patch mode
            $exam->sections()->delete();

            // TOS breakdown for this exam's target_items, keyed by topic name, so each
            // question's Bloom's Level can be resolved from its position within its topic
            // (see createQuestion()) instead of a fixed per-type mapping.
            $levelsByTopic = collect();
            if ($exam->target_items) {
                $breakdown = CourseTopic::targetBreakdown(
                    $exam->programAssignment->course_id,
                    $exam->grading_period,
                    (int) $exam->target_items
                );
                $levelsByTopic = collect($breakdown['topics'])->keyBy('topic');
            }
            $topicPositions = [];
            $sectionLevels = $exam->sectionLevels(count($request->input('sections', [])));

            foreach (array_values($request->input('sections', [])) as $sectionIndex => $sectionData) {
                $section = $exam->sections()->create([
                    'title'        => $sectionData['title'],
                    'instructions' => $sectionData['instructions'] ?? null,
                    'order'        => $sectionIndex,
                ]);

                foreach ($sectionData['questions'] ?? [] as $questionIndex => $questionData) {
                    $this->createQuestion($section->id, null, $questionData, $questionIndex, $levelsByTopic, $topicPositions, $sectionLevels[$sectionIndex] ?? null, $sectionIndex);
                }
            }
        });

        return response()->json($exam->load('sections.questions.children'));
    }

    // Only the fields a question needs, so nothing else rides along in the saved list.
    protected function archivedItem(array $q, bool $top = true): array
    {
        $item = [
            'type'          => (string) ($q['type'] ?? ''),
            'topic'         => $q['topic'] ?? null,
            'question_text' => (string) ($q['question_text'] ?? ''),
            'points'        => max(1, (int) ($q['points'] ?? 1)),
            'options'       => is_array($q['options'] ?? null) ? $q['options'] : null,
            'bloom_level'   => in_array($q['bloom_level'] ?? null, BloomLevels::LEVELS, true) ? $q['bloom_level'] : null,
            'children'      => array_map(fn ($c) => $this->archivedItem((array) $c, false), array_values(array_filter((array) ($q['children'] ?? []), 'is_array'))),
        ];
        if ($top) {
            $item['from_section'] = $q['from_section'] ?? null;
            $item['archived_at'] = $q['archived_at'] ?? now()->toIso8601String();
        }

        return $item;
    }

    protected function createQuestion(int $sectionId, ?int $parentId, array $data, int $order, $levelsByTopic, array &$topicPositions, ?array $partLevels = null, int $sectionIndex = 0): void
    {
        // Bloom's Level: a value the faculty explicitly picked (validated above as one of
        // the 6 real levels — never free text) is trusted and kept as-is, so a manual
        // override actually sticks instead of being silently recomputed away. Otherwise
        // it's resolved from this question's position within its topic's own running
        // count, against the TOS's per-level breakdown — e.g. the 1st-5th question under a
        // topic land under Remembering, the 6th-10th under Understanding, matching the
        // TOS's own numbering, regardless of the question's format/type (instructor's
        // requirement: exam items must align to both the TOS and Bloom's Taxonomy). Case
        // Analysis containers carry no level of their own. The per-topic position still
        // advances for every question regardless of whether it was manually set, so
        // later auto-resolved questions in the same topic don't skip/repeat a slot.
        $bloomLevel = null;
        if ($data['type'] !== 'case-analysis') {
            $topic = $data['topic'] ?? null;
            $position = null;
            if ($topic) {
                // Within a TOS test, positions count only that test's questions.
                $key = $partLevels ? $topic . '|' . $sectionIndex : $topic;
                $topicPositions[$key] = ($topicPositions[$key] ?? 0) + 1;
                $position = $topicPositions[$key];
            }

            if (!empty($data['bloom_level'])) {
                $bloomLevel = $data['bloom_level'];
            } elseif ($topic && $levelsByTopic->has($topic)) {
                // A topic with no items in this test's levels still belongs to the test.
                $bloomLevel = CourseTopic::resolveBloomLevelForPosition($levelsByTopic->get($topic), $position, $partLevels)
                    ?? ($partLevels ? end($partLevels) : BloomLevels::bloomFor($data['type']));
            } else {
                // No topic assigned, or the topic has no TOS data (e.g. exam wasn't
                // started from a TOS target) — fall back to the type's own default level.
                $bloomLevel = BloomLevels::bloomFor($data['type']);
            }
        }

        $question = ExamQuestion::create([
            'exam_section_id' => $sectionId,
            'parent_id'       => $parentId,
            'type'            => $data['type'],
            'topic'           => $data['topic'] ?? null,
            'bloom_level'     => $bloomLevel,
            'question_text'   => $data['question_text'],
            'points'          => $data['points'],
            'options'         => $data['options'] ?? null,
            'order'           => $order,
            'bank_archived_at' => $data['bank_archived_at'] ?? null,
        ]);

        foreach ($data['children'] ?? [] as $childIndex => $childData) {
            $this->createQuestion($sectionId, $question->id, $childData, $childIndex, $levelsByTopic, $topicPositions, $partLevels, $sectionIndex);
        }
    }

    // The exam's instructor, or a co-instructor of the course this term (read-only).
    public function tos(Exam $exam)
    {
        abort_unless($exam->tosVisibleTo(auth()->user()), 403);

        $exam->load('sections.questions.children', 'programAssignment', 'faculty');

        return response()->json($exam->finalTos() + [
            'made_by'     => $exam->faculty->name ?? null,
            'instructors' => $exam->courseInstructors()->pluck('name')->all(),
        ]);
    }

    // TOS Generator preview (Panel comment #8: Total Hours auto-fetched from OBE data,
    // no manual input). Every generate also persists a Tos/TosTopic snapshot — matching
    // the manuscript's ERD, which models TableOfSpecifications as a stored entity, not a
    // purely on-the-fly computation.
    public function tosTarget(Request $request)
    {
        $request->validate([
            'program_assignment_id' => 'required|exists:program_assignments,id',
            'grading_period'        => 'required|in:Prelim,Midterm,Final',
            'total_items'           => 'required|integer|min:1',
            'test_count'            => 'nullable|integer|min:1|max:' . TestParts::MAX,
        ]);

        $assignment = ProgramAssignment::where('id', $request->program_assignment_id)
            ->where('faculty_id', auth()->id())
            ->firstOrFail();

        $breakdown = CourseTopic::targetBreakdown($assignment->course_id, $request->grading_period, (int) $request->total_items);

        // The Exam Builder asks without a test count (it only needs the per-topic targets).
        $saved = Tos::where('program_assignment_id', $assignment->id)
            ->where('grading_period', $request->grading_period)
            ->value('parts');
        $saved = is_string($saved) ? json_decode($saved, true) : $saved;

        // Generating a TOS saves it. The Exam Builder only reads, so opening an exam never
        // changes the saved TOS.
        if ($request->test_count) {
            $breakdown['parts'] = TestParts::forCount((int) $request->test_count);
            $this->persistTos($assignment, $request->grading_period, $breakdown);
        } else {
            $breakdown['parts'] = $saved ?: $breakdown['parts'];
        }

        return response()->json($breakdown);
    }

    // Saves (or replaces) the persisted TOS snapshot for this program assignment +
    // grading period.
    private function persistTos(ProgramAssignment $assignment, string $gradingPeriod, array $breakdown): Tos
    {
        $tos = Tos::updateOrCreate(
            ['program_assignment_id' => $assignment->id, 'grading_period' => $gradingPeriod],
            [
                'total_hours'  => $breakdown['total_hours'] ?? 0,
                'total_items'  => $breakdown['total_items'] ?? 0,
                'total_points' => $breakdown['total_points'] ?? 0,
                'parts'        => $breakdown['parts'] ?? null,
                'created_by'   => auth()->id(),
            ]
        );

        $tos->topics()->delete();
        foreach ($breakdown['topics'] as $topic) {
            TosTopic::create([
                'tos_id'          => $tos->id,
                'course_topic_id' => $topic['id'] ?? null,
                'topic'           => $topic['topic'] ?? '',
                'hours'           => $topic['hours'] ?? 0,
                'weight_percent'  => $topic['weight_percent'] ?? 0,
                'target_items'    => $topic['target_items'] ?? 0,
                'topic_points'    => $topic['topic_points'] ?? 0,
                'levels'          => $topic['levels'] ?? [],
            ]);
        }

        return $tos;
    }

    // Downloadable, editable .docx matching the official TOS template — faculty fill in
    // the schedule, sign, or adjust wording after downloading; nothing round-trips back.
    // Only for a finished exam, because the Bloom's levels come from its questions.
    public function tosDownload(Exam $exam)
    {
        abort_unless($exam->tosVisibleTo(auth()->user()), 403);

        $exam->load('sections.questions.children', 'programAssignment.course', 'faculty');

        $tos = $exam->finalTos();
        abort_unless(empty($tos['issues']), 422, "The TOS isn't ready yet:\n" . implode("\n", $tos['issues']));

        $course = $exam->programAssignment->course;
        $path = (new TosDocumentBuilder())->build($course, $exam->grading_period, $tos, $exam->faculty, $exam->courseInstructors());

        return response()->download($path, 'TOS-' . $course->code . '-' . $exam->grading_period . '.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    // The TOS file the download makes, for the TOS preview in the Exam Builder.
    public function tosPreviewFile(Request $request, Exam $exam)
    {
        abort_unless($exam->tosVisibleTo(auth()->user()), 403);

        $exam->load('sections.questions.children', 'programAssignment.course', 'faculty');

        $tos = $exam->finalTos();
        abort_unless(empty($tos['issues']), 422, "The TOS isn't ready yet:\n" . implode("\n", $tos['issues']));

        $path = (new TosDocumentBuilder())->build($exam->programAssignment->course, $exam->grading_period, $tos, $exam->faculty, $exam->courseInstructors());

        return $this->previewResponse($request, $path);
    }

    public function finalize(Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        abort_if($exam->isFinalized(), 422, 'This exam is already finalized.');

        $exam->load('sections.questions.children', 'programAssignment');
        $reasons = $exam->incompletenessReasons();
        if (!empty($reasons)) {
            abort(422, "This exam isn't finished yet:\n" . implode("\n", $reasons));
        }

        $exam->update([
            'status'       => 'finalized',
            'finalized_at' => now(),
        ]);

        return back()->with('success', 'Exam finalized. You can now download it for printing.');
    }

    // Generated fresh on every request (not a stored file) so an edit made after
    // finalizing — finalized exams stay fully editable — is always reflected,
    // instead of serving a stale export from whenever it was first finalized.
    public function download(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        abort_unless($exam->isFinalized(), 422, 'Finalize this exam first before downloading it.');

        $exam->load(['programAssignment.course', 'sections.questions.children']);

        $phpWord = (new ExamDocumentBuilder($this->printOptions($request, $exam)))->build($exam);

        $filename = $exam->programAssignment->course->code . '-' . $exam->grading_period . '-Exam.docx';

        // Written to a real temp file and served with a known Content-Length,
        // instead of response()->streamDownload()'s callback-based streaming —
        // some server setups (output buffering/compression interacting with a
        // streamed binary response) were truncating/corrupting the .docx in
        // transit even though the generated content itself was valid.
        // tempnam() both creates AND reserves this exact path — write to it
        // as-is (the download's shown filename is set separately below via
        // $filename, so this temp name/extension never surfaces to the user).
        $tempPath = tempnam(sys_get_temp_dir(), 'exam_');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    // Font, size, paper and layout from Download Options — remembered on the exam so the exam and
    // its answer key (and later downloads) match. Without a choice, the exam's saved one
    // or the college default (Admin → Settings) is used.
    protected function printOptions(Request $request, Exam $exam): array
    {
        $request->validate(ExamPrintOptions::rules());

        if ($request->hasAny(['font', 'size', 'paper', 'layout'])) {
            $exam->update(array_filter([
                'print_font'      => $request->query('font'),
                'print_font_size' => $request->query('size') ? (int) $request->query('size') : null,
                'print_paper'     => $request->query('paper'),
                'print_layout'    => $request->query('layout'),
            ]));
        }

        return ExamPrintOptions::forExam($exam);
    }

    // Separate file from download() on purpose — a faculty member should be able to hand
    // out the student copy without ever risking the answers riding along on a trailing page.
    public function answerKey(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        abort_unless($exam->isFinalized(), 422, 'Finalize this exam first before downloading its answer key.');

        $exam->load(['programAssignment.course', 'sections.questions.children']);

        $phpWord = (new ExamDocumentBuilder($this->printOptions($request, $exam)))->buildAnswerKey($exam);

        $filename = $exam->programAssignment->course->code . '-' . $exam->grading_period . '-AnswerKey.docx';

        $tempPath = tempnam(sys_get_temp_dir(), 'examkey_');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    // Print Settings in the Exam Builder: saved on the exam, any time (draft or finalized).
    public function savePrintOptions(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        $request->validate(ExamPrintOptions::rules('font', 'size', 'paper', true, 'layout'));

        $exam->update([
            'print_font'      => $request->font,
            'print_font_size' => (int) $request->size,
            'print_paper'     => $request->paper,
            'print_layout'    => $request->layout,
        ]);

        return response()->json(['message' => 'Print settings saved.', 'options' => ExamPrintOptions::forExam($exam)]);
    }

    // The exam (or its answer key) exactly as it will print, before or after finalizing.
    // It only shows on screen; downloading still waits for Finalize.
    public function preview(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        $kind = $request->query('kind') === 'answer-key' ? 'answer-key' : 'exam';
        $exam->load('programAssignment.course');
        $finalized = $exam->isFinalized();
        $name = $exam->programAssignment->course->code . '-' . $exam->grading_period . ($kind === 'exam' ? '-Exam' : '-AnswerKey') . '.docx';

        return view('files.viewer', [
            'file' => [
                'title'    => ($kind === 'exam' ? 'Exam Preview' : 'Answer Key Preview') . ' — ' . $exam->title,
                'name'     => $name,
                'type'     => 'docx',
                'size'     => 0,
                'uploader' => null,
                'date'     => null,
            ],
            'previewAs'   => 'docx',
            'rawUrl'      => url("/faculty/exam-generator/{$exam->id}/preview/file?kind={$kind}"),
            'pdfUrl'      => \App\Services\OnlyOffice::isConfigured() ? url("/faculty/exam-generator/{$exam->id}/preview/file?kind={$kind}&format=pdf") : null,
            'downloadUrl' => $finalized ? url("/faculty/exam-generator/{$exam->id}/{$kind}") : null,
            'notice'      => $finalized ? null : 'Draft — finalize the exam to download it',
        ]);
    }

    public function previewFile(Request $request, Exam $exam)
    {
        abort_unless($exam->faculty_id === auth()->id(), 403);
        $exam->load(['programAssignment.course', 'sections.questions.children']);

        $builder = new ExamDocumentBuilder(ExamPrintOptions::forExam($exam));
        $phpWord = $request->query('kind') === 'answer-key' ? $builder->buildAnswerKey($exam) : $builder->build($exam);

        $tempPath = tempnam(sys_get_temp_dir(), 'exampreview_');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        return $this->previewResponse($request, $tempPath);
    }

    // The Word file, or with ?format=pdf the same file as a PDF laid out by the document
    // editor service (exact pages). 503 when that isn't available, so the page draws the
    // Word file itself instead.
    protected function previewResponse(Request $request, string $docxPath)
    {
        if ($request->query('format') === 'pdf') {
            $pdf = app(PrintPreview::class)->pdf($docxPath);
            @unlink($docxPath);
            abort_if($pdf === null, 503, 'The PDF preview is not available right now.');

            return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
        }

        return response()->file($docxPath, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }

    public function destroy(Exam $exam)
    {
        // Drafts and finalized exams alike can be deleted by the faculty member who made them.
        abort_unless($exam->faculty_id === auth()->id(), 403);

        $exam->delete();

        // The builder deletes with fetch(); a redirect here would be followed with the
        // same DELETE method and fail, so it gets a plain JSON answer instead.
        if (request()->expectsJson()) {
            return response()->json(['message' => 'Exam deleted.']);
        }

        return back()->with('success', 'Exam deleted.');
    }

    // AI-assisted question drafting (human-in-the-loop — nothing is persisted here,
    // faculty review/edit/delete drafts in the builder just like manually-typed ones).
    // Faculty still picks the question FORMAT ($type) for the whole batch, but each
    // item's Bloom's Level is resolved from its position within the topic against the
    // TOS breakdown — e.g. if the topic's TOS says positions 1-5 are Remembering and
    // 6-10 are Understanding, and the faculty already has 4 questions for this topic and
    // asks for 3 more (all Multiple Choice, say), positions 5-7 resolve to Remembering,
    // Remembering, Understanding — so the 3 generated MC questions land at those levels
    // respectively (display only; re-derived server-side from position again on save).
    public function generateQuestions(Request $request)
    {
        $request->validate([
            'course_topic_id' => 'required|exists:course_topics,id',
            'type'            => ['required', Rule::in(QuestionGeneratorService::SUPPORTED_TYPES)],
            'count'           => 'required|integer|min:1|max:10',
            'existing_count'  => 'nullable|integer|min:0',
            'target_items'    => 'nullable|integer|min:0',
            'existing_questions'   => 'nullable|array|max:500',
            'existing_questions.*' => 'nullable|string|max:5000',
            // The Bloom's levels of the TOS test the questions go into, and how many of this
            // topic's questions that test already has.
            'part_levels'          => 'nullable|array',
            'part_levels.*'        => ['string', Rule::in(BloomLevels::LEVELS)],
            'part_existing_count'  => 'nullable|integer|min:0',
        ]);

        $topic = CourseTopic::whereIn('course_id', $this->assignedCourseIds())
            ->where('id', $request->course_topic_id)
            ->firstOrFail();

        if (! $topic->notes && ! $topic->module_path) {
            return response()->json([
                'message' => 'Upload a module for this topic first — Course Coordination → Topics & Hours.',
            ], 422);
        }

        // Only PDFs are fed to Claude as a document — DOCX modules already had their
        // text extracted into $topic->notes at upload time (see storeModuleFile()
        // in CourseCoordinationController), so there's nothing further to attach here.
        $modulePath = ($topic->module_path && str_ends_with(strtolower($topic->module_path), '.pdf'))
            ? \Illuminate\Support\Facades\Storage::disk('public')->path($topic->module_path)
            : null;

        $topicRow = null;
        if ($request->target_items) {
            $breakdown = CourseTopic::targetBreakdown($topic->course_id, $topic->grading_period, (int) $request->target_items);
            $topicRow = collect($breakdown['topics'])->firstWhere('topic', $topic->topic);
        }

        $existingCount = (int) ($request->existing_count ?? 0);
        $count = (int) $request->count;
        $existingTexts = array_values(array_filter(
            $request->input('existing_questions', []),
            fn($t) => is_string($t) && QuestionSimilarity::normalize($t) !== ''
        ));

        // The AI only fills what the TOS still needs for this topic.
        if ($topicRow) {
            $remaining = max(0, (int) $topicRow['target_items'] - $existingCount);
            if ($remaining === 0) {
                return response()->json([
                    'message' => "\"{$topic->topic}\" already has all {$topicRow['target_items']} questions set in the TOS.",
                ], 422);
            }
            if ($count > $remaining) {
                return response()->json([
                    'message' => "\"{$topic->topic}\" needs only {$remaining} more " . ($remaining === 1 ? 'question' : 'questions') . " to reach the {$topicRow['target_items']} set in the TOS. Generate {$remaining} or fewer.",
                ], 422);
            }
        }

        // Resolve each new question's Bloom's Level from its position within the topic,
        // continuing after whatever's already been added for it.
        $levels = [];
        $partLevels = $request->input('part_levels') ?: null;
        $start = $partLevels ? (int) ($request->part_existing_count ?? 0) : $existingCount;
        for ($p = $start + 1; $p <= $start + $count; $p++) {
            $levels[] = CourseTopic::resolveBloomLevelForPosition($topicRow, $p, $partLevels);
        }
        $bloomLevelsForPrompt = array_values(array_unique(array_filter($levels)));

        try {
            $drafts = (new QuestionGeneratorService())->generate(
                $request->type, $topic->topic, trim(($topic->notes ?? '') . ($topic->keyPointList() ? "\n\nKey points of this topic:\n- " . implode("\n- ", $topic->keyPointList()) : '')), $count, $modulePath, $bloomLevelsForPrompt, $existingTexts
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Anthropic\Core\Exceptions\AnthropicException $e) {
            report($e);

            return response()->json([
                'message' => 'The AI couldn\'t create questions right now. Please try again in a minute. If it keeps happening, contact the administrator.',
            ], 502);
        }

        // AI check: drop any generated question that repeats (exactly or nearly) one
        // already in the exam or another one from this same batch.
        $known = array_map(fn($t) => ['label' => '', 'text' => $t], $existingTexts);
        $kept = [];
        foreach ($drafts as $draft) {
            if (QuestionSimilarity::findMatch($draft['question_text'] ?? '', $known)) {
                continue;
            }
            $kept[] = $draft;
            $known[] = ['label' => '', 'text' => $draft['question_text'] ?? ''];
        }
        $skipped = count($drafts) - count($kept);
        $drafts = $kept;

        if (empty($drafts) && $skipped > 0) {
            return response()->json([
                'message' => 'Every generated question repeated one already in the exam, so none were added. Try again, or add more key points for this topic.',
            ], 422);
        }

        if (empty($drafts)) {
            return response()->json([
                'message' => 'The AI could not write questions for this topic this time. Try again, or add more key points for this topic.',
            ], 422);
        }

        $fallbackBloom = BloomLevels::bloomFor($request->type);

        return response()->json([
            'skipped'   => $skipped,
            'questions' => collect($drafts)->values()->map(fn($d, $i) => [
                'type'          => $request->type,
                'topic'         => $topic->topic,
                'question_text' => $d['question_text'],
                'options'       => $d['options'],
                'points'        => 1,
                'bloom_level'   => $levels[$i] ?? $fallbackBloom, // display only — re-derived server-side on save regardless
            ])->all(),
        ]);
    }

    // Courses this faculty is actually assigned to teach this term — used for the
    // security check on generateQuestions()'s course_topic_id.
    protected function assignedCourseIds()
    {
        return ProgramAssignment::where('faculty_id', auth()->id())
            ->where('school_year', AcademicTerm::currentSchoolYear())
            ->where('semester', AcademicTerm::currentSemester())
            ->pluck('course_id');
    }

    // ─── Item Bank ──────────────────────────────────────────────────
    // A view over this faculty's own past questions — no separate storage, so there's
    // nothing to keep in sync when the original question is edited or deleted.

    public function bankItems(Request $request)
    {
        $request->validate(['course_id' => 'required|exists:courses,id', 'archived' => 'nullable|boolean']);

        $items = ExamQuestion::whereNull('parent_id')
            ->when($request->boolean('archived'), fn($q) => $q->whereNotNull('bank_archived_at'), fn($q) => $q->whereNull('bank_archived_at'))
            ->whereHas('section.exam', function ($q) use ($request) {
                $q->where('faculty_id', auth()->id())
                    ->whereHas('programAssignment', fn($pa) => $pa->where('course_id', $request->course_id));
            })
            ->with('children')
            ->latest()
            ->get();

        return response()->json($items);
    }

    // Bulk Archive / Restore in the Item Bank. Archiving only hides questions from the
    // Item Bank — they stay in the exams they belong to, finalized ones included.
    public function archiveBankItems(Request $request)
    {
        $request->validate([
            'ids'      => 'required|array|min:1|max:500',
            'ids.*'    => 'integer',
            'archived' => 'required|boolean',
        ], ['ids.required' => 'Select at least one question first.', 'ids.min' => 'Select at least one question first.']);

        $count = ExamQuestion::whereIn('id', $request->ids)
            ->whereNull('parent_id')
            ->whereHas('section.exam', fn($q) => $q->where('faculty_id', auth()->id()))
            ->update(['bank_archived_at' => $request->boolean('archived') ? now() : null]);

        $noun = $count === 1 ? 'question' : 'questions';

        return response()->json([
            'count'   => $count,
            'message' => $request->boolean('archived')
                ? "{$count} {$noun} archived. They no longer appear in the Item Bank but stay in their exams."
                : "{$count} {$noun} restored to the Item Bank.",
        ]);
    }

    public function reuseItem(Request $request, ExamQuestion $question)
    {
        // The source question must belong to one of this faculty's own exams
        abort_unless($question->section->exam->faculty_id === auth()->id(), 403);

        $request->validate(['exam_section_id' => 'required|exists:exam_sections,id']);

        // The target section must also belong to one of this faculty's own exams
        $targetSection = ExamSection::findOrFail($request->exam_section_id);
        abort_unless($targetSection->exam->faculty_id === auth()->id(), 403);

        // Adding this item must not push any topic past its TOS count.
        $exam = $targetSection->exam->load('sections.questions.children', 'programAssignment');
        $counts = [];
        $untagged = 0;
        foreach ($exam->sections as $section) {
            Exam::tallyTopics($section->questions, $counts, $untagged);
        }
        $match = QuestionSimilarity::findMatch($question->question_text, array_filter(
            QuestionSimilarity::examItems($exam->sections, (bool) $exam->restart_numbering),
            fn($item) => QuestionSimilarity::normalize($item['text']) === QuestionSimilarity::normalize($question->question_text)
        ));
        if ($match) {
            return response()->json(['message' => "This question is already in the exam ({$match[0]})."], 422);
        }

        $adding = [];
        $none = 0;
        Exam::tallyTopics([$question->load('children')], $adding, $none);
        $targets = $exam->topicTargets();
        foreach ($targets ? $adding : [] as $topic => $n) {
            if (!array_key_exists($topic, $targets)) {
                return response()->json(['message' => "This question can't be added: \"{$topic}\" is not one of the topics in this exam's TOS."], 422);
            }
            if (($counts[$topic] ?? 0) + $n > $targets[$topic]) {
                $left = max(0, $targets[$topic] - ($counts[$topic] ?? 0));
                return response()->json(['message' => $left === 0
                    ? "This question can't be added: \"{$topic}\" already has all {$targets[$topic]} questions set in the TOS."
                    : "This question can't be added: it has {$n} items for \"{$topic}\", but the TOS has room for only {$left} more."], 422);
            }
        }

        $clone = $this->cloneQuestion($question, $targetSection->id, null);

        return response()->json($clone->load('children'), 201);
    }

    protected function cloneQuestion(ExamQuestion $source, int $targetSectionId, ?int $targetParentId): ExamQuestion
    {
        $nextOrder = ExamQuestion::where('exam_section_id', $targetSectionId)
            ->where('parent_id', $targetParentId)
            ->max('order') + 1;

        $clone = ExamQuestion::create([
            'exam_section_id' => $targetSectionId,
            'parent_id'       => $targetParentId,
            'type'            => $source->type,
            'topic'           => $source->topic,
            'bloom_level'     => $source->bloom_level,
            'question_text'   => $source->question_text,
            'points'          => $source->points,
            'options'         => $source->options,
            'order'           => $nextOrder,
        ]);

        foreach ($source->children as $child) {
            $this->cloneQuestion($child, $targetSectionId, $clone->id);
        }

        return $clone;
    }
}
