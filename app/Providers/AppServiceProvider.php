<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Announcement;
use App\Models\SubmissionRequirement;
use App\Models\TemplateDocument;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Support\SystemNotifications::register();

        // PhpWord writes text into the .docx XML unescaped by default, so a topic or
        // question containing "&" or "<" produced a file Word refuses to open.
        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

        // Plain-language validation messages (lang/en/validation.php): a file limit is
        // shown in MB instead of kilobytes, and allowed types as "PDF, DOC or DOCX".
        Validator::replacer('max', function ($message, $attribute, $rule, $parameters) {
            $kb = (float) $parameters[0];

            return str_replace([':max', ':mb'], [$parameters[0], rtrim(rtrim(number_format($kb / 1024, 1), '0'), '.')], $message);
        });
        $types = function ($message, $attribute, $rule, $parameters) {
            $list = array_map(fn($t) => strtoupper(str_contains($t, '/') ? substr($t, strpos($t, '/') + 1) : $t), $parameters);
            $last = array_pop($list);

            return str_replace([':types', ':values'], $list ? implode(', ', $list) . ' or ' . $last : $last, $message);
        };
        Validator::replacer('mimes', $types);
        Validator::replacer('mimetypes', $types);

        // Share the sidebar's permissions and badge counts with all views. The composer runs
        // for every view and partial (each card, the bell, ...), so the data is worked out
        // once per request and reused, instead of re-querying for every partial.
        View::composer('*', function ($view) {
            // Error pages must render even when the database is the problem.
            if (str_starts_with($view->getName(), 'errors') || !Auth::check()) {
                return;
            }

            $view->with(self::navData());
        });
    }

    // Worked out on the first view of a request and kept on that request.
    protected static function navData(): array
    {
        $request = request();
        if ($request->attributes->has('nav_data')) {
            return $request->attributes->get('nav_data');
        }

        $user = Auth::user();
        $role = $user->role;

        $permissions = DB::table('role_permissions')
            ->where('role', $role)
            ->pluck('is_enabled', 'module')
            ->toArray();

        // Faculty work on their template copies in the editor for now, with no CMS page.
        if ($role === 'faculty') {
            $permissions['cms'] = false;
        }
        // The System CMS (template elements and site content) belongs to the Admin/Dean.
        if ($role === 'secretary') {
            $permissions['system-cms'] = false;
        }
        if ($role === 'program_head') {
            $permissions['official-documents'] = false;
        }

        $data = [
            'navPermissions'           => $permissions,
            'unreadAnnouncementsCount' => Announcement::unreadCountFor($user),
        ];

        // Only faculty submit against requirements and receive the
        // templates the Dean sends, so these counts only apply to them.
        if ($role === 'faculty') {
            $data['urgentSubmissionsCount'] = SubmissionRequirement::urgentCountFor($user);
            \App\Support\SystemNotifications::remindDeadlines($user);
            $data['newTemplatesCount'] = TemplateDocument::newCountFor($user);
        }

        // What waits on the other roles (and the faculty's new Shared Library files).
        $data = array_merge($data, \App\Support\NavBadges::for($user));

        $request->attributes->set('nav_data', $data);

        return $data;
    }
}
