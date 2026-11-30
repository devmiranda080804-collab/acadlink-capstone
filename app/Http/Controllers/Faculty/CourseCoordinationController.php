<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseTopic;
use App\Models\ProgramAssignment;
use App\Models\TemplateDocument;
use App\Services\AcademicDocumentValidator;
use App\Services\ModuleKeyPointsService;
use App\Support\AcademicTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;

class CourseCoordinationController extends Controller
{
    // Courses this faculty is actually assigned to teach this term — the same
    // scoping used by the Assessment Generator's Subject dropdown.
    protected function assignedCourseIds()
    {
        return ProgramAssignment::where('faculty_id', auth()->id())
            ->where('school_year', AcademicTerm::currentSchoolYear())
            ->where('semester', AcademicTerm::currentSemester())
            ->pluck('course_id');
    }

    public function index(Request $request)
    {
        $courseIds = $this->assignedCourseIds();

        $courses = Course::whereIn('id', $courseIds)->curriculumOrder()->get();

        $selectedCourse = null;
        $materials = collect();
        $courseOutcomes = collect();
        $courseTopics = collect();
        // The official, currently-distributed Course Guide format for this
        // faculty's own program — a real link from Course Coordination into
        // the Template Library, so uploading an OBTL doesn't mean hunting
        // through a separate page for the required format first.
        $officialCourseGuide = collect(auth()->user()->programCodes())
            ->map(fn ($code) => TemplateDocument::currentForProgramAndType($code, 'course_guide'))
            ->filter()
            ->first();

        if ($request->filled('course_id')) {
            $selectedCourse = Course::where('id', $request->course_id)
                ->whereIn('id', $courseIds) // security: only assigned courses
                ->first();

            if ($selectedCourse) {
                $materials = $selectedCourse->materials()->latest()->get()->groupBy('type');
                $courseOutcomes = $selectedCourse->outcomes()->with('programOutcomes')->get();
                $courseTopics = $selectedCourse->topics()->get()->groupBy('grading_period');
            }
        }

        return view('faculty.course-coordination', compact('courses', 'selectedCourse', 'materials', 'courseOutcomes', 'courseTopics', 'officialCourseGuide'));
    }

    // ─── Topics & Hours (OBTL) ──────────────────────────────────────
    // Faculty prepare their own OBTL for the courses they're assigned to teach —
    // shared per course, so co-instructors on the same course see and build on
    // the same topic list. Feeds the Assessment Generator's TOS Generator
    // (Panel comment #8: Total Hours must be auto-fetched from OBE data).

    // How the topic form's fields are named in validation messages. The form has one
    // "Week" box ("3", or "1-2" for several weeks), split into week_from/week_to.
    const TOPIC_FIELD_NAMES = ['week_from' => 'Week', 'week_to' => 'Week'];
    const TOPIC_MESSAGES = [
        'week_from.required' => 'Enter the week, for example 3, or 1-2 for a topic over several weeks.',
        'week_from.integer'  => 'Enter the week as a number, for example 3, or a range like 1-2.',
        'week_to.integer'    => 'Enter the week as a number, for example 3, or a range like 1-2.',
        'week_to.gte'        => 'In a range of weeks, the second week can\'t be earlier than the first (for example 1-2, not 2-1).',
    ];

    // "3" -> week 3; "1-2" (or "1 – 2", "1 to 2") -> weeks 1 to 2. Anything else is left
    // as-is in week_from so the validation explains what to type.
    protected function splitWeek(Request $request): void
    {
        if (!$request->has('week')) {
            return;
        }
        $week = trim((string) $request->input('week'));
        if (preg_match('/^(\d+)\s*(?:-|–|—|to)\s*(\d+)$/iu', $week, $m)) {
            $request->merge(['week_from' => $m[1], 'week_to' => $m[2]]);
        } else {
            $request->merge(['week_from' => $week === '' ? null : $week, 'week_to' => null]);
        }
    }

    public function storeCourseTopic(Request $request)
    {
        $this->splitWeek($request);
        $request->validate([
            'course_id'      => 'required|exists:courses,id',
            'grading_period' => 'required|in:Prelim,Midterm,Final',
            'topic'          => 'required|string|max:255',
            'week_from'      => 'required|integer|min:1|max:' . CourseTopic::MAX_WEEK,
            'week_to'        => 'nullable|integer|gte:week_from|max:' . CourseTopic::MAX_WEEK,
            'hours'          => 'required|integer|min:1',
            'key_points'     => 'nullable|string|max:5000',
            // Required when first adding a topic — Teaching Notes alone is not
            // enough grounding for the Assessment Generator's AI question
            // drafting. Editing an existing topic can still leave it as-is
            // (see updateCourseTopic()), since it may already have a module.
            'module'         => 'required|file|mimes:pdf,docx|max:20480', // 20MB max
        ], self::TOPIC_MESSAGES, self::TOPIC_FIELD_NAMES);

        // Security: only for courses this faculty is actually assigned to teach
        $course = Course::whereIn('id', $this->assignedCourseIds())
            ->where('id', $request->course_id)
            ->firstOrFail();

        if ($duplicate = $this->duplicateTopic($course->id, $request->topic)) {
            return back()->withErrors(['topic' => $duplicate])->withInput()->with('active_tab', 'topics');
        }

        $nextOrder = CourseTopic::where('course_id', $course->id)
            ->where('grading_period', $request->grading_period)
            ->max('order') + 1;

        $moduleData = $this->storeModuleFile($request);
        if ($moduleData['error']) {
            return back()->withErrors(['module' => $moduleData['error']])->with('active_tab', 'topics');
        }

        CourseTopic::create([
            'course_id'        => $course->id,
            'grading_period'   => $request->grading_period,
            'topic'            => $request->topic,
            'weeks'            => CourseTopic::weeksValue((int) $request->week_from, $request->filled('week_to') ? (int) $request->week_to : null),
            'hours'            => $request->hours,
            // A Word module's text, kept for the AI (it can't read Word files directly).
            'notes'            => $moduleData['extracted_notes'],
            'key_points'       => self::keyPointsValue($request->key_points),
            'module_path'      => $moduleData['module_path'],
            'module_file_name' => $moduleData['module_file_name'],
            'order'            => $nextOrder,
            'created_by'       => auth()->id(),
        ]);

        return back()->with('success', 'Topic added.')->with('active_tab', 'topics');
    }

    public function updateCourseTopic(Request $request, CourseTopic $courseTopic)
    {
        abort_unless($this->assignedCourseIds()->contains($courseTopic->course_id), 403);

        $this->splitWeek($request);
        $request->validate([
            'topic'  => 'required|string|max:255',
            'week_from' => 'required|integer|min:1|max:' . CourseTopic::MAX_WEEK,
            'week_to'   => 'nullable|integer|gte:week_from|max:' . CourseTopic::MAX_WEEK,
            'hours'  => 'required|integer|min:1',
            'key_points' => 'nullable|string|max:5000',
            'module' => 'nullable|file|mimes:pdf,docx|max:20480',
        ], self::TOPIC_MESSAGES, self::TOPIC_FIELD_NAMES);

        if ($duplicate = $this->duplicateTopic($courseTopic->course_id, $request->topic, $courseTopic->id)) {
            return back()->withErrors(['topic' => $duplicate])->withInput()->with('active_tab', 'topics');
        }

        $data = [
            'topic' => $request->topic,
            'weeks' => CourseTopic::weeksValue((int) $request->week_from, $request->filled('week_to') ? (int) $request->week_to : null),
            'hours' => $request->hours,
            'key_points' => self::keyPointsValue($request->key_points),
        ];

        if ($request->hasFile('module')) {
            $moduleData = $this->storeModuleFile($request);
            if ($moduleData['error']) {
                return back()->withErrors(['module' => $moduleData['error']])->with('active_tab', 'topics');
            }

            if ($courseTopic->module_path) {
                Storage::disk('public')->delete($courseTopic->module_path);
            }
            $data['module_path'] = $moduleData['module_path'];
            $data['module_file_name'] = $moduleData['module_file_name'];
            // A new module replaces the text kept from the old one (none for a PDF).
            $data['notes'] = $moduleData['extracted_notes'];
        }

        $courseTopic->update($data);

        return back()->with('success', 'Topic updated.')->with('active_tab', 'topics');
    }

    // Called when the instructor picks a module in the topic form: the AI reads it and
    // suggests key points. Nothing is saved here; the list goes back into the form.
    public function suggestKeyPoints(Request $request)
    {
        $request->validate([
            'module' => 'required|file|mimes:pdf,docx|max:20480',
            'topic'  => 'nullable|string|max:255',
        ], self::TOPIC_MESSAGES, self::TOPIC_FIELD_NAMES);

        $file = $request->file('module');
        $isPdf = strtolower($file->getClientOriginalExtension()) === 'pdf';
        $text = $isPdf ? null : $this->extractDocxText($file->getRealPath());

        if (! $isPdf && trim((string) $text) === '') {
            return response()->json(['points' => [], 'message' => 'No text was found in this Word file, so no key points could be suggested.'], 422);
        }

        try {
            $points = app(ModuleKeyPointsService::class)->suggest((string) $request->topic, $isPdf ? $file->getRealPath() : null, $text);
        } catch (\RuntimeException $e) {
            return response()->json(['points' => [], 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['points' => [], 'message' => 'The AI couldn\'t read this module right now. You can type the key points yourself or try again.'], 422);
        }

        if (! $points) {
            return response()->json(['points' => [], 'message' => 'The AI found no key points in this module. You can type them yourself.'], 422);
        }

        return response()->json(['points' => $points]);
    }

    // Saved one point per line; an empty list is saved as null.
    protected static function keyPointsValue(?string $value): ?string
    {
        $points = ModuleKeyPointsService::clean($value);

        return $points ? implode("\n", $points) : null;
    }

    // A topic name can appear only once in a course, in any grading period. Case, spacing
    // and punctuation don't make a different topic.
    protected function duplicateTopic(int $courseId, string $topic, ?int $exceptId = null): ?string
    {
        $key = self::topicKey($topic);
        $existing = CourseTopic::where('course_id', $courseId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->get(['id', 'topic', 'grading_period'])
            ->first(fn ($t) => self::topicKey($t->topic) === $key);

        return $existing
            ? '"' . $existing->topic . '" is already a topic of this course (' . $existing->grading_period . '). Use a different topic name, or edit the existing one.'
            : null;
    }

    protected static function topicKey(string $topic): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($topic)));
    }

    // Stores the uploaded module file. PDFs are kept as-is — the Assessment
    // Generator feeds the actual PDF to Claude's document input directly, the
    // highest-fidelity option. DOCX files can't be read natively by the API, so
    // their text is extracted here (once, at upload time) and used to fill/replace
    // Teaching Notes instead — everything downstream only ever needs to check
    // "is there a PDF" vs "is there text", never re-parse the DOCX.
    //
    // A content sanity-check runs first — anything can be picked in a file
    // dialog, and if what's uploaded isn't actually teaching content, the
    // Assessment Generator's AI question drafting would have nothing real
    // to read from later. Returns ['error' => ...] instead of storing when
    // the content clearly doesn't look like a module.
    protected function storeModuleFile(Request $request): array
    {
        $result = ['module_path' => null, 'module_file_name' => null, 'extracted_notes' => null, 'error' => null];

        if (! $request->hasFile('module')) {
            return $result;
        }

        $file = $request->file('module');

        $check = (new AcademicDocumentValidator())->validate($file->getRealPath(), $file->getClientOriginalExtension(), 'module');
        if (!$check['valid']) {
            $result['error'] = ($check['reason'] ?? 'This file does not appear to be a teaching module.')
                . ' Please upload the actual learning material for this topic.';
            return $result;
        }

        $path = $file->store('course-topic-modules', 'public');
        if (! $path) {
            // The disk refused the file (e.g. the folder is not writable): never keep a topic pointing at no file.
            report(new \RuntimeException('Could not save a topic module to storage/app/public/course-topic-modules.'));
            $result['error'] = 'The module file could not be saved. Please try again, or contact the system administrator if it keeps happening.';
            return $result;
        }
        $result['module_path'] = $path;
        $result['module_file_name'] = $file->getClientOriginalName();

        if (strtolower($file->getClientOriginalExtension()) === 'docx') {
            $result['extracted_notes'] = $this->extractDocxText($file->getRealPath());
        }

        return $result;
    }

    // Fails open — a malformed .docx or a PhpWord parsing error shouldn't 500
    // the whole upload; the module file itself is still stored either way,
    // this only skips auto-filling Teaching Notes from it.
    protected function extractDocxText(string $path): ?string
    {
        try {
            $phpWord = IOFactory::load($path);
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $t = $element->getText();
                        $text .= (is_string($t) ? $t : '') . "\n";
                    } elseif (method_exists($element, 'getElements')) {
                        foreach ($element->getElements() as $child) {
                            if (method_exists($child, 'getText')) {
                                $childText = $child->getText();
                                $text .= is_string($childText) ? $childText : '';
                            }
                        }
                        $text .= "\n";
                    }
                }
            }

            return trim($text);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    public function destroyCourseTopic(CourseTopic $courseTopic)
    {
        abort_unless($this->assignedCourseIds()->contains($courseTopic->course_id), 403);

        if ($courseTopic->module_path) {
            Storage::disk('public')->delete($courseTopic->module_path);
        }
        $courseTopic->delete();

        return back()->with('success', 'Topic removed.')->with('active_tab', 'topics');
    }

    // ─── Official OBTL document upload ─────────────────────────────
    // The actual prepared-and-signed OBTL file (matching the real, formal
    // document faculty already produce) — the structured Topics & Hours above
    // are the computable extract of it that the TOS Generator relies on.

    public function storeMaterial(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title'     => 'required|string|max:255',
            'version'   => 'nullable|string|max:20',
            'file'      => 'required|file|mimes:pdf,doc,docx,xls,xlsx,zip|max:20480', // 20MB max
        ]);

        // Security: only for courses this faculty is actually assigned to teach
        $course = Course::whereIn('id', $this->assignedCourseIds())
            ->where('id', $request->course_id)
            ->firstOrFail();

        $file = $request->file('file');

        // Content sanity-check — this upload is specifically claimed to be the
        // official OBTL, so it should actually look like one.
        $check = (new AcademicDocumentValidator())->validate($file->getRealPath(), $file->getClientOriginalExtension(), 'obtl');
        if (!$check['valid']) {
            return back()->withErrors([
                'file' => ($check['reason'] ?? 'This file does not appear to be an OBTL document.')
                    . ' Please upload the official OBTL file for this course.',
            ])->with('active_tab', 'topics');
        }

        $path = $file->store('course-materials', 'public');
        if (!$path) {
            // The disk refused the file (e.g. the folder is not writable): never keep a record without its file.
            report(new \RuntimeException('Could not save a course material to storage/app/public/course-materials.'));
            return back()->withErrors(['file' => 'The file could not be saved. Please try again, or contact the system administrator if it keeps happening.'])
                ->with('active_tab', 'topics');
        }

        CourseMaterial::create([
            'course_id'   => $course->id,
            'uploaded_by' => auth()->id(),
            'title'       => $request->title,
            'type'        => 'obtl',
            'file_path'   => $path,
            'file_name'   => $file->getClientOriginalName(),
            'file_type'   => $file->getClientOriginalExtension(),
            'version'     => $request->version ?: 'v1.0',
            'file_size'   => $file->getSize(),
        ]);

        return back()->with('success', 'OBTL document uploaded successfully.')->with('active_tab', 'topics');
    }

    public function destroyMaterial(CourseMaterial $material)
    {
        abort_unless(
            $material->type === 'obtl' && $this->assignedCourseIds()->contains($material->course_id),
            403
        );

        Storage::disk('public')->delete($material->file_path);
        $material->delete();

        return back()->with('success', 'OBTL document deleted.')->with('active_tab', 'topics');
    }
}
