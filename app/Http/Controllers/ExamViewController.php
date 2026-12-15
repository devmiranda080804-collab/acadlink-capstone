<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Faculty\ExamGeneratorController;
use App\Models\Exam;
use App\Services\ExamDocumentBuilder;
use App\Services\OnlyOffice;
use App\Support\ExamPrintOptions;
use Illuminate\Http\Request;
use PhpOffice\PhpWord\IOFactory;

// An exam as it will print, opened by the Dean or Program Head from the Analytics lists.
// For viewing only: no editing, no download and never the answer key.
class ExamViewController extends ExamGeneratorController
{
    public function viewOnly(Exam $exam)
    {
        $this->authorizeView($exam);
        $course = $exam->programAssignment->course;
        $base = url(str_replace('_', '-', auth()->user()->role) . "/analytics/exams/{$exam->id}/file");

        return view('files.viewer', [
            'file' => [
                'title'    => $exam->title,
                'name'     => $course->code . '-' . $exam->grading_period . '-Exam.docx',
                'type'     => 'docx',
                'size'     => 0,
                'uploader' => $exam->faculty->name ?? null,
                'date'     => $exam->created_at,
            ],
            'previewAs'   => 'docx',
            'rawUrl'      => $base,
            'pdfUrl'      => OnlyOffice::isConfigured() ? $base . '?format=pdf' : null,
            'downloadUrl' => null,
            'notice'      => $exam->isFinalized() ? 'View only' : 'View only — not yet finalized',
        ]);
    }

    public function viewOnlyFile(Request $request, Exam $exam)
    {
        $this->authorizeView($exam);
        $exam->load('sections.questions.children');

        $tempPath = tempnam(sys_get_temp_dir(), 'examview_');
        IOFactory::createWriter((new ExamDocumentBuilder(ExamPrintOptions::forExam($exam)))->build($exam), 'Word2007')->save($tempPath);

        return $this->previewResponse($request, $tempPath);
    }

    // The Dean sees every exam; a Program Head, the exams of the program they are working on.
    protected function authorizeView(Exam $exam): void
    {
        $user = auth()->user();
        $exam->loadMissing(['programAssignment.course', 'faculty']);
        $course = $exam->programAssignment?->course;
        abort_unless((bool) $course, 404);
        abort_unless($user->role === 'admin' || ($user->role === 'program_head' && $course->program === $user->program), 403, 'You do not have access to this exam.');
    }
}
