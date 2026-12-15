<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseOutcome;
use App\Models\CourseTopic;
use App\Models\ProgramAssignment;
use App\Models\ProgramOutcome;
use App\Models\Submission;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Support\AcademicTerm;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

// Sample records for a demo, so "Courses with Complete Files" and "Shared Courses Aligned"
// have something to count. It only adds what a course still lacks; existing records are never
// changed, and courses that would need that are skipped. Everything added is named "SAMPLE"
// and listed in a file, so --remove takes out exactly those records.
class AnalyticsSample extends Command
{
    protected $signature = 'analytics:sample
        {--courses=2 : How many courses to complete for each tile}
        {--apply : Save the records (without it, only shows what would be added)}
        {--remove : Delete every record this command added}';

    protected $description = 'Add (or remove) SAMPLE records for the complete and aligned courses in Analytics';

    const MANIFEST = 'analytics-sample.json';

    // Deleted in this order.
    const MODELS = [
        'submissions' => Submission::class, 'materials' => CourseMaterial::class, 'topics' => CourseTopic::class,
        'course_outcomes' => CourseOutcome::class, 'program_outcomes' => ProgramOutcome::class,
    ];

    protected array $added = [];
    protected array $files = [];
    protected array $plan = [];

    public function handle(AnalyticsService $analytics): int
    {
        if ($this->option('remove')) {
            return $this->remove();
        }
        if (Storage::disk('local')->exists(self::MANIFEST)) {
            $this->error('Sample records are already there. Run with --remove first.');
            return self::FAILURE;
        }

        $sy = AcademicTerm::currentSchoolYear();
        $sem = AcademicTerm::currentSemester();
        $limit = max(1, (int) $this->option('courses'));
        $filing = collect($analytics->courseFilingStatus(null, null, $sy, $sem)['per_course'])->keyBy(fn ($r) => $r['course']->id);
        $shared = collect($analytics->courseCoordinationStatusReport(null, $sy, $sem)['courses'])->keyBy('course_id');

        // Shared courses first: one course can then count in both tiles.
        $ready = fn ($id) => $this->outcomesUsable($id);
        $align = $shared->where('aligned', false)->filter(fn ($r, $id) => $ready($id))
            ->sortBy(fn ($r) => count($r['missing']))->take($limit)->keys();
        $complete = $filing->where('complete', false)->filter(fn ($r, $id) => $ready($id) && $this->filesUsable($r['course']))
            ->sortBy(fn ($r, $id) => [$align->contains($id) ? 0 : 1, $r['required'] - $r['validated']])->take($limit)->keys();

        $apply = (bool) $this->option('apply');
        DB::beginTransaction();
        try {
            foreach ($align->merge($complete)->unique() as $id) {
                $course = Course::findOrFail($id);
                $this->addOutcomes($course);
                if ($align->contains($id)) {
                    $this->addShared($course);
                }
                if ($complete->contains($id)) {
                    $this->addFiles($course, $sy, $sem);
                }
            }
            $after = [$analytics->courseFilingStatus(null, null, $sy, $sem), collect($analytics->courseCoordinationStatusReport(null, $sy, $sem)['courses'])];

            if ($apply) {
                foreach ($this->files as $path => $title) {
                    $this->writeFile($path, $title);
                }
                if (!Storage::disk('local')->put(self::MANIFEST, json_encode(['records' => $this->added, 'files' => array_keys($this->files)], JSON_PRETTY_PRINT))) {
                    throw new \RuntimeException('Could not save the list of sample records.');
                }
                DB::commit();
            } else {
                DB::rollBack();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            Storage::disk('public')->delete(array_keys($this->files));
            Storage::disk('local')->delete(self::MANIFEST);
            throw $e;
        }

        $this->table(['Course', $apply ? 'Added' : 'Would add'], $this->plan);
        $this->info("Courses with Complete Files: {$filing->where('complete', true)->count()} -> {$after[0]['courses_filed']} of {$after[0]['courses']}");
        $this->info("Shared Courses Aligned: {$shared->where('aligned', true)->count()} -> {$after[1]->where('aligned', true)->count()} of {$after[1]->count()}");
        $this->line($apply ? 'Saved. To take them out: php artisan analytics:sample --remove' : 'Preview only, nothing was saved. Add --apply to save.');

        return self::SUCCESS;
    }

    // A real outcome with no mapping, or a real file the Secretary has not validated, is left alone.
    protected function outcomesUsable(int $courseId): bool
    {
        return CourseOutcome::where('course_id', $courseId)->doesntHave('programOutcomes')->doesntExist();
    }

    protected function requirements(Course $course)
    {
        $sy = AcademicTerm::currentSchoolYear();
        $sem = AcademicTerm::currentSemester();

        return SubmissionRequirement::where('per_course', true)->where('program', $course->program)->get()
            ->filter(fn ($r) => $r->termSchoolYear() === $sy && $r->termSemester() === $sem);
    }

    protected function filesUsable(Course $course): bool
    {
        return Submission::where('course_id', $course->id)->whereIn('requirement_id', $this->requirements($course)->pluck('id'))
            ->where(fn ($q) => $q->whereNull('filing_status')->orWhere('filing_status', '!=', Submission::FILING_VALIDATED))->doesntExist();
    }

    protected function addOutcomes(Course $course): void
    {
        if (CourseOutcome::where('course_id', $course->id)->exists()) {
            return;
        }
        $po = ProgramOutcome::where('program', $course->program)->orderBy('order')->first()
            ?? $this->record('program_outcomes', $course, ProgramOutcome::create([
                'program' => $course->program, 'code' => 'SAMPLE PO1', 'description' => 'SAMPLE program outcome for demonstration.', 'order' => 1, 'created_by' => $this->staff($course),
            ]), 'Program Outcome');
        $co = $this->record('course_outcomes', $course, CourseOutcome::create([
            'course_id' => $course->id, 'code' => 'SAMPLE CO1', 'description' => 'SAMPLE course outcome for demonstration.', 'order' => 1, 'created_by' => $this->staff($course),
        ]), 'Course Outcome mapped to ' . $po->code);
        $co->programOutcomes()->attach($po->id);
    }

    protected function addShared(Course $course): void
    {
        foreach (['syllabus' => 'Syllabus', 'obtl' => 'OBTL', 'tos' => 'TOS'] as $type => $label) {
            if (CourseMaterial::where('course_id', $course->id)->where('type', $type)->exists()) {
                continue;
            }
            $title = "SAMPLE {$label} - {$course->code}";
            $path = $this->file('course-materials', $title);
            $this->record('materials', $course, CourseMaterial::create([
                'course_id' => $course->id, 'uploaded_by' => $this->staff($course), 'title' => $title, 'type' => $type,
                'file_path' => $path, 'file_name' => $title . '.docx', 'file_type' => 'docx', 'version' => 'v1.0', 'file_size' => 0,
            ]), "Official {$label}");
        }
        foreach (['Prelim', 'Midterm', 'Final'] as $period) {
            if (CourseTopic::where('course_id', $course->id)->where('grading_period', $period)->where('hours', '>', 0)->exists()) {
                continue;
            }
            $this->record('topics', $course, CourseTopic::create([
                'course_id' => $course->id, 'grading_period' => $period, 'topic' => "SAMPLE {$period} topic", 'weeks' => '1', 'hours' => 3,
                'order' => 1 + (int) CourseTopic::where('course_id', $course->id)->where('grading_period', $period)->max('order'), 'created_by' => $this->staff($course),
            ]), "{$period} topic");
        }
    }

    protected function addFiles(Course $course, string $sy, string $sem): void
    {
        $facultyId = ProgramAssignment::where('course_id', $course->id)->where('school_year', $sy)->where('semester', $sem)->value('faculty_id');
        foreach ($this->requirements($course) as $req) {
            if (Submission::where('requirement_id', $req->id)->where('course_id', $course->id)->exists()) {
                continue;
            }
            $title = 'SAMPLE ' . Str::limit($req->title, 60, '') . " - {$course->code}";
            // No checker is named: nobody on staff actually checked this file.
            $this->record('submissions', $course, Submission::create([
                'requirement_id' => $req->id, 'faculty_id' => $facultyId, 'course_id' => $course->id,
                'file_path' => $this->file('submissions', $title), 'file_name' => $title . '.docx', 'file_type' => 'docx', 'file_size' => 0,
                'status' => $req->is_overdue ? 'late' : 'submitted', 'submitted_at' => now(),
                'filing_status' => Submission::FILING_VALIDATED, 'filing_checked_at' => now(),
            ]), "Validated file: {$req->title}");
        }
    }

    protected function record(string $kind, Course $course, $model, string $what)
    {
        $this->added[$kind][] = $model->id;
        $this->plan[] = [$course->code, $what];

        return $model;
    }

    // The program's head, or the Dean: sample records are not counted as a faculty member's work.
    protected function staff(Course $course): int
    {
        return User::where('role', 'program_head')->whereNull('archived_at')->inProgram($course->program)->value('id')
            ?? User::where('role', 'admin')->value('id');
    }

    protected function file(string $folder, string $title): string
    {
        $path = $folder . '/sample-' . Str::random(24) . '.docx';
        $this->files[$path] = $title;

        return $path;
    }

    protected function writeFile(string $path, string $title): void
    {
        $word = new PhpWord();
        $section = $word->addSection();
        $section->addText(htmlspecialchars($title), ['bold' => true, 'size' => 16]);
        $section->addText('Sample file for demonstration only. This is not an official document.');
        $temp = tempnam(sys_get_temp_dir(), 'sample_');
        IOFactory::createWriter($word, 'Word2007')->save($temp);
        $size = filesize($temp);
        $saved = Storage::disk('public')->put($path, file_get_contents($temp));
        @unlink($temp);
        if (!$saved) {
            throw new \RuntimeException("Could not save {$path}.");
        }
        Submission::where('file_path', $path)->update(['file_size' => $size]);
        CourseMaterial::where('file_path', $path)->update(['file_size' => $size]);
    }

    protected function remove(): int
    {
        $manifest = json_decode(Storage::disk('local')->get(self::MANIFEST) ?? '', true);
        if (!$manifest) {
            $this->info('There are no sample records to remove.');
            return self::SUCCESS;
        }

        $count = 0;
        $kept = 0;
        DB::transaction(function () use ($manifest, &$count, &$kept) {
            foreach (self::MODELS as $kind => $class) {
                foreach ($class::whereIn('id', $manifest['records'][$kind] ?? [])->get() as $model) {
                    // Someone may have replaced a sample with real work since: keep that.
                    $name = $model->file_name ?? $model->topic ?? $model->code;
                    if (!str_starts_with((string) $name, 'SAMPLE')) {
                        $kept++;
                        continue;
                    }
                    $model->delete();
                    $count++;
                }
            }
        });
        Storage::disk('public')->delete($manifest['files']);
        Storage::disk('local')->delete(self::MANIFEST);
        $this->info("Removed {$count} sample records." . ($kept ? " Kept {$kept} that were replaced or renamed." : ''));

        return self::SUCCESS;
    }
}
