<?php

namespace App\Http\Controllers\ProgramHead;

use App\Http\Controllers\Controller;
use App\Models\TemplateDocument;

// Read-only: the Dean sends approved templates straight to programs, so the
// Program Head sees what their faculty received but no longer distributes.
class TemplateReviewController extends Controller
{
    public function index()
    {
        $myProgram = auth()->user()->program;

        // Opening Templates counts as seeing what the Dean sent, which clears the sidebar count.
        $now = now();
        $unseen = \App\Support\NavBadges::newProgramTemplates(auth()->user())->pluck('id');
        if ($unseen->isNotEmpty()) {
            \App\Models\TemplateDocumentView::insertOrIgnore($unseen->map(fn ($id) => [
                'template_document_id' => $id, 'user_id' => auth()->id(), 'viewed_at' => $now,
            ])->all());
        }

        $term = \App\Support\AcademicTerm::requested(request());
        $templates = TemplateDocument::submitted()->with(['creator', 'reviewer', 'programs'])
            ->inTerm(...$term)
            ->whereNull('superseded_at')
            ->whereHas('programs', fn($p) => $p->where('program', $myProgram)->whereNotNull('distributed_at'))
            ->latest()
            ->get();

        return view('program-head.template-review', compact('templates', 'myProgram', 'term'));
    }
}
