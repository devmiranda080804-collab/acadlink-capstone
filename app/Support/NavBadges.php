<?php

namespace App\Support;

use App\Models\CourseMaterial;
use App\Models\SharedResource;
use App\Models\Submission;
use App\Models\TemplateDocument;
use App\Models\User;

// The red counts in the sidebar for things that wait on the signed-in user, beyond
// announcements and the faculty's templates and deadlines (worked out in AppServiceProvider).
class NavBadges
{
    public static function for(User $user): array
    {
        return match ($user->role) {
            'admin'        => ['pendingApprovalsCount' => self::pendingApprovals()],
            'secretary'    => ['returnedTemplatesCount' => self::returnedTemplates(), 'filingToCheckCount' => self::filingToCheck()],
            'program_head' => ['newTemplatesCount' => self::newProgramTemplates($user)->count()],
            'faculty'      => ['newSharedCount' => self::newShared($user)],
            default        => [],
        };
    }

    // Templates the Secretary submitted that wait for the Dean's decision.
    public static function pendingApprovals(): int
    {
        return TemplateDocument::whereNull('superseded_at')->where('status', TemplateDocument::STATUS_PENDING)->count();
    }

    // Templates the Dean returned: the Secretary has to correct and resubmit them.
    public static function returnedTemplates(): int
    {
        return TemplateDocument::whereNull('superseded_at')->where('status', TemplateDocument::STATUS_RETURNED)->count();
    }

    // Per-course files the faculty submitted this term that the Secretary hasn't validated or returned yet.
    public static function filingToCheck(): int
    {
        $year = AcademicTerm::currentSchoolYear();
        $semester = AcademicTerm::currentSemester();

        return Submission::whereNull('filing_status')
            ->whereNotNull('course_id')
            ->whereHas('requirement', fn ($r) => $r->where('per_course', true)->where(function ($q) use ($year, $semester) {
                // older requirements without a term follow the current term, as on the Course Filing page
                $q->where(fn ($t) => $t->where('school_year', $year)->where('semester', $semester))->orWhereNull('school_year');
            }))
            ->count();
    }

    // Templates the Dean sent to the Program Head's program that the Program Head hasn't opened the Templates page for.
    public static function newProgramTemplates(User $user)
    {
        return TemplateDocument::whereNull('superseded_at')
            ->whereHas('programs', fn ($p) => $p->whereIn('program', $user->programCodes())->whereNotNull('distributed_at'))
            ->whereDoesntHave('views', fn ($v) => $v->where('user_id', $user->id));
    }

    // Files other faculty of the same program added to the Shared Library since this faculty member last opened it
    // (never opened: the past week, so a first visit isn't a wall of old files).
    public static function newShared(User $user): int
    {
        $since = $user->shared_library_seen_at ?? now()->subWeek();
        $programs = $user->programCodes();
        if (!$programs) {
            return 0;
        }

        $shared = SharedResource::whereIn('program', $programs)
            ->where('shared_by', '!=', $user->id)
            ->where('created_at', '>', $since)
            ->count();
        $materials = CourseMaterial::whereHas('course', fn ($c) => $c->whereIn('program', $programs))
            ->where('uploaded_by', '!=', $user->id)
            ->where('created_at', '>', $since)
            ->count();

        return $shared + $materials;
    }
}
