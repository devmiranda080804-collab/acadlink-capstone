<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\TemplateDocument;
use App\Models\TemplateDocumentView;
use App\Models\User;
use App\Support\AcademicTerm;
use App\Support\FileLinks;

// Submission Tracking (panel comment, CAPS2 Phase 1, Major #1): every template the
// Secretary's office sent to the Dean, one row per submitted file (each version is its own
// submission), and where it stands now — waiting for the Dean, returned with a reason,
// approved, sent to programs, opened by faculty, or replaced by a newer version. Works like
// the document tracking in Course Filing, but for the Secretary's own submissions.
class SubmissionTrackingController extends Controller
{
    public const STAGES = [
        'waiting'  => 'Waiting for the Dean',
        'returned' => 'Returned to you',
        'approved' => 'Approved, not yet sent',
        'sent'     => 'Sent to programs',
        'replaced' => 'Replaced by a newer version',
    ];

    public function index()
    {
        $term = AcademicTerm::requested(request());
        $me = auth()->id();

        $templates = TemplateDocument::with(['creator:id,name,role', 'reviewer:id,name', 'programs.distributor:id,name'])
            ->inTerm(...$term)
            ->submitted()
            ->whereHas('creator', fn ($q) => $q->where('role', 'secretary'))
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->get();

        // Who has opened each sent template (counted only among the faculty it reached),
        // and how many faculty it reached, in a few queries.
        $openedBy = TemplateDocumentView::whereIn('template_document_id', $templates->pluck('id'))
            ->get(['template_document_id', 'user_id'])
            ->groupBy('template_document_id')->map(fn ($rows) => $rows->pluck('user_id')->unique());
        $facultyByProgram = [];
        $facultyIn = function (array $programs) use (&$facultyByProgram) {
            $ids = collect();
            foreach ($programs as $program) {
                $ids = $ids->merge($facultyByProgram[$program] ??= User::where('role', 'faculty')->whereNull('archived_at')->inProgram($program)->pluck('id'));
            }
            return $ids->unique();
        };
        $newerVersion = $templates->groupBy('root_template_id')->map(fn ($v) => $v->sortByDesc('version')->values());

        $rows = $templates->map(function (TemplateDocument $t) use ($openedBy, $facultyIn, $newerVersion, $me) {
            $sent = $t->programs->whereNotNull('distributed_at')->sortBy('distributed_at')->values();
            $reach = $facultyIn($sent->pluck('program')->all());
            $opened = $openedBy->get($t->id, collect())->intersect($reach)->count();
            $replacedBy = $t->superseded_at ? $newerVersion->get($t->root_template_id, collect())->first(fn ($v) => $v->version > $t->version) : null;

            $stage = match (true) {
                $t->isSuperseded() => 'replaced', // incl. a returned one fixed in a newer version
                $t->isPending()  => 'waiting',
                $t->isReturned() => 'returned',
                $sent->isNotEmpty() => 'sent',
                default => 'approved',
            };

            // The steps of the Course Filing-style tracker, oldest first.
            $steps = [[
                'label' => 'Sent to the Dean',
                'state' => 'done',
                'when'  => $this->when($t->submitted_at ?? $t->created_at),
                'by'    => $t->creator?->name,
            ]];
            if ($t->isPending()) {
                $steps[] = ['label' => 'Dean is reviewing', 'state' => 'current', 'when' => null, 'by' => null];
            } elseif ($t->isReturned()) {
                $steps[] = ['label' => 'Returned by the Dean', 'state' => 'returned', 'when' => $this->when($t->reviewed_at), 'by' => $t->reviewer?->name, 'note' => $t->return_reason];
            } else {
                $steps[] = ['label' => 'Approved by the Dean', 'state' => 'done', 'when' => $this->when($t->reviewed_at), 'by' => $t->reviewer?->name];
                if ($sent->isEmpty()) {
                    $steps[] = ['label' => 'Waiting to be sent to programs', 'state' => $t->isSuperseded() ? 'skipped' : 'current', 'when' => null, 'by' => null];
                } else {
                    foreach ($sent as $p) {
                        $steps[] = ['label' => 'Sent to ' . $p->program, 'state' => 'done', 'when' => $this->when($p->distributed_at), 'by' => $p->distributor?->name];
                    }
                    $steps[] = ['label' => 'Opened by faculty', 'state' => $reach->isNotEmpty() && $opened >= $reach->count() ? 'done' : 'current', 'when' => null,
                        'by' => $opened . ' of ' . $reach->count() . ' faculty'];
                }
            }
            if ($t->isSuperseded()) {
                $steps[] = ['label' => $replacedBy ? 'Replaced by version ' . $replacedBy->version : 'Replaced by a newer version', 'state' => 'skipped', 'when' => $this->when($t->superseded_at), 'by' => null];
            }

            return [
                'id'         => $t->id,
                'title'      => $t->title,
                'type'       => TemplateDocument::typeLabel($t->type),
                'icon'       => TemplateDocument::typeIcon($t->type),
                'version'    => $t->version,
                'submitted'  => $this->when($t->submitted_at ?? $t->created_at),
                'by'         => $t->creator?->name,
                'mine'       => $t->created_by === $me,
                'stage'      => $stage,
                'stageLabel' => self::STAGES[$stage],
                'dean'       => match (true) {
                    $t->isPending()  => ['label' => 'Waiting', 'tone' => 'wait', 'detail' => null],
                    $t->isReturned() => ['label' => 'Returned', 'tone' => 'bad', 'detail' => $this->when($t->reviewed_at)],
                    default          => ['label' => 'Approved', 'tone' => 'good', 'detail' => $this->when($t->reviewed_at)],
                },
                'programs'   => $sent->pluck('program')->all(),
                'opened'     => $sent->isEmpty() ? null : ['count' => $opened, 'of' => $reach->count()],
                'steps'      => $steps,
                'viewUrl'    => $t->file_path ? FileLinks::view('template', $t->id) : null,
            ];
        })->values();

        $counts = collect(self::STAGES)->map(fn ($label, $key) => $rows->where('stage', $key)->count());

        return view('secretary.submission-tracking', [
            'rows'   => $rows,
            'counts' => $counts,
            'stages' => self::STAGES,
            'term'   => $term,
        ]);
    }

    protected function when($date): ?string
    {
        return $date ? \App\Support\DisplayTime::format($date) : null;
    }
}
