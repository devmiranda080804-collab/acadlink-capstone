<?php

namespace App\Http\Controllers;

use App\Models\ContentModule;
use App\Models\FileVersion;
use App\Models\CourseMaterial;
use App\Models\CourseTopic;
use App\Models\RepositoryDocument;
use App\Models\SharedResource;
use App\Models\Submission;
use App\Models\SystemDocument;
use App\Models\TemplateDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

// One way to open every uploaded file in the system: a viewer page that previews it,
// the raw file shown inline (never downloaded), and a separate download. Each source
// keeps the same visibility rules its own page already applies.
class FileController extends Controller
{
    const PREVIEW_IMAGES = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    public function show(string $source, int $id)
    {
        $file = $this->resolve($source, $id);

        $type = strtolower($file['type']);
        $previewAs = match (true) {
            $type === 'pdf' => 'pdf',
            $type === 'docx' => 'docx',
            in_array($type, self::PREVIEW_IMAGES, true) => 'image',
            default => 'none',
        };

        return view('files.viewer', [
            'file'        => $file,
            'previewAs'   => $previewAs,
            'rawUrl'      => url("/files/{$source}/{$id}/raw"),
            // Word files are shown as the PDF the document editor makes, so pages look as in Word.
            'pdfUrl'      => $previewAs === 'docx' && \App\Services\OnlyOffice::isConfigured() ? url("/files/{$source}/{$id}/pdf") : null,
            'downloadUrl' => url("/files/{$source}/{$id}/download"),
        ]);
    }

    // A Word file as a PDF, laid out by the document editor service (letterhead images,
    // text boxes, headers and footers in their real places). The PDF is kept until the file
    // changes, so a file is converted once. 503 when it can't be made: the viewer then draws
    // the Word file itself.
    public function pdf(string $source, int $id)
    {
        $file = $this->resolve($source, $id);
        abort_unless(strtolower($file['type']) === 'docx', 404);

        $disk = Storage::disk('public');
        $cache = 'file-previews/' . $source . '-' . $id . '-' . sha1($file['path'] . '|' . $file['size'] . '|' . $disk->lastModified($file['path'])) . '.pdf';
        $local = Storage::disk('local');

        if (!$local->exists($cache)) {
            $pdf = app(\App\Services\PrintPreview::class)->pdf($disk->path($file['path']));
            abort_if($pdf === null, 503, 'The PDF preview is not available right now.');
            // Older previews of the same file are no longer needed.
            foreach ($local->files('file-previews') as $old) {
                if (str_starts_with(basename($old), $source . '-' . $id . '-')) {
                    $local->delete($old);
                }
            }
            $local->put($cache, $pdf);
        }

        return response($local->get($cache), 200, [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function raw(string $source, int $id)
    {
        $file = $this->resolve($source, $id);

        return Storage::disk('public')->response($file['path'], $file['name'], [
            'Content-Disposition' => 'inline; filename="' . addslashes($file['name']) . '"',
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    public function download(string $source, int $id)
    {
        $file = $this->resolve($source, $id);

        return Storage::disk('public')->download($file['path'], $file['name']);
    }

    // Finds the file, checks the current user may see it, and returns its details.
    protected function resolve(string $source, int $id): array
    {
        $user = auth()->user();

        [$record, $allowed, $title, $uploader, $date] = match ($source) {
            'template' => $this->template($id, $user),
            'material' => $this->material($id, $user),
            'topic' => $this->topic($id, $user),
            'shared' => $this->shared($id, $user),
            'repository' => $this->repository($id, $user),
            'submission' => $this->submission($id, $user),
            'module' => $this->module($id, $user),
            'system' => $this->system($id, $user),
            'version' => $this->fileVersion($id, $user),
            default => abort(404),
        };

        abort_unless($allowed, 403, 'You do not have access to this file.');

        $path = $source === 'topic' ? $record->module_path : $record->file_path;
        $name = $source === 'topic' ? $record->module_file_name : $record->file_name;
        abort_unless($path && Storage::disk('public')->exists($path), 404, 'This file could not be found. It may have been removed.');

        $type = $record->file_type ?? pathinfo($name ?: $path, PATHINFO_EXTENSION);

        return [
            'path'     => $path,
            'name'     => $name ?: basename($path),
            'type'     => $type,
            'size'     => Storage::disk('public')->size($path),
            'title'    => $title,
            'uploader' => $uploader,
            'date'     => $date,
        ];
    }

    protected function isStaff(User $user): bool
    {
        return in_array($user->role, ['admin', 'secretary'], true);
    }

    protected function template(int $id, User $user): array
    {
        $t = TemplateDocument::with(['creator', 'programs'])->findOrFail($id);
        $allowed = $this->isStaff($user) || collect($user->programCodes())->contains(fn ($code) => $t->isDistributedTo($code));

        return [$t, $allowed, $t->title, $t->creator->name ?? null, $t->created_at];
    }

    protected function material(int $id, User $user): array
    {
        $m = CourseMaterial::with(['course', 'uploader'])->findOrFail($id);
        $allowed = $this->isStaff($user) || ($m->course && $user->belongsToProgram($m->course->program));

        return [$m, $allowed, $m->title, $m->uploader->name ?? null, $m->created_at];
    }

    protected function topic(int $id, User $user): array
    {
        $t = CourseTopic::with(['course', 'creator'])->findOrFail($id);
        $allowed = $this->isStaff($user) || ($t->course && $user->belongsToProgram($t->course->program));

        return [$t, $allowed, $t->topic . ' (module)', $t->creator->name ?? null, $t->updated_at];
    }

    protected function shared(int $id, User $user): array
    {
        $r = SharedResource::with('sharer')->findOrFail($id);
        $allowed = $user->role === 'admin' || $user->belongsToProgram($r->program);

        return [$r, $allowed, $r->title, $r->sharer->name ?? null, $r->created_at];
    }

    protected function repository(int $id, User $user): array
    {
        $d = RepositoryDocument::with('uploader')->findOrFail($id);

        return [$d, $this->isStaff($user), $d->title, $d->uploader->name ?? null, $d->created_at];
    }

    protected function submission(int $id, User $user): array
    {
        $s = Submission::with(['requirement', 'faculty'])->findOrFail($id);
        $allowed = $this->isStaff($user)
            || $s->faculty_id === $user->id
            || ($user->role === 'program_head' && $s->requirement && $user->belongsToProgram($s->requirement->program))
            // A shared faculty member's file counts in each of their programs, so those
            // programs' heads may open it too (panel comment #27).
            || ($user->role === 'program_head' && $s->requirement && $s->faculty
                && $s->requirement->counterparts()->contains(fn ($r) => $user->belongsToProgram($r->program) && $s->faculty->belongsToProgram($r->program)))
            // Faculty teaching the same course see the file that covers it.
            || ($user->role === 'faculty' && $s->course_id && $s->requirement
                && \App\Models\ProgramAssignment::where('course_id', $s->course_id)->where('faculty_id', $user->id)
                    ->where('school_year', $s->requirement->termSchoolYear())->where('semester', $s->requirement->termSemester())->exists());

        return [$s, $allowed, $s->requirement->title ?? 'Submission', $s->faculty->name ?? null, $s->submitted_at ?? $s->created_at];
    }

    protected function fileVersion(int $id, User $user): array
    {
        $v = FileVersion::with(['versionable', 'editor'])->findOrFail($id);

        return [$v, (bool) $v->versionable?->canEdit($user), ($v->versionable->title ?? 'Document') . ' (earlier version)', $v->editor->name ?? null, $v->saved_at ?? $v->created_at];
    }

    protected function system(int $id, User $user): array
    {
        $d = SystemDocument::with('creator')->findOrFail($id);

        return [$d, $d->canView($user), $d->title, $d->creator->name ?? null, $d->created_at];
    }

    protected function module(int $id, User $user): array
    {
        $m = ContentModule::with('creator')->findOrFail($id);

        return [$m, $m->canView($user), $m->title, $m->creator->name ?? null, $m->created_at];
    }
}
