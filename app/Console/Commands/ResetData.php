<?php

namespace App\Console\Commands;

use App\Models\SystemDocument;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Clears the test data before the system is filled with real CBMA data. One Admin/Dean
// account stays so someone can still sign in and create the real accounts. The system's own
// set-up stays: settings, the System CMS (site content, dropdown lists, document layouts,
// official system documents), template types, roles and permissions, programs, courses and
// their outcomes. Everything people made while testing goes, with its uploaded files.
//
//   php artisan acadlink:reset-data                 -> shows what would be removed (nothing changes)
//   php artisan acadlink:reset-data --keep=EMAIL --force   -> removes it
class ResetData extends Command
{
    protected $signature = 'acadlink:reset-data {--keep= : Email of the Admin/Dean account to keep} {--force : Actually remove the data}';

    protected $description = 'Remove all test accounts and records, keeping one Admin/Dean account and the system set-up';

    // Records people made while using the system: emptied completely.
    const CLEAR_TABLES = [
        'announcement_programs', 'announcement_reads', 'announcements',
        'calendar_activities',
        'collaborative_document_viewers', 'document_presence', 'document_versions', 'collaborative_documents',
        'content_module_shares', 'content_modules',
        'course_materials', 'course_topics',
        'exam_questions', 'exam_sections', 'exams', 'tos_topics', 'tos',
        'shared_resources', 'repository_documents',
        'submissions', 'submission_requirements',
        'template_document_views', 'template_document_programs', 'template_documents',
        'program_assignments',
        'notifications', 'audit_logs',
        'password_reset_tokens', 'sessions',
        'jobs', 'failed_jobs', 'job_batches',
    ];

    // Upload folders (public disk) that only hold files of the records above.
    const CLEAR_FOLDERS = [
        'content-modules', 'course-materials', 'course-topic-modules', 'repository',
        'shared-resources', 'submissions', 'template-documents', 'templates',
    ];

    public function handle(): int
    {
        $keep = $this->option('keep')
            ? User::where('email', $this->option('keep'))->first()
            : User::where('role', 'admin')->orderBy('id')->first();

        if (!$keep || $keep->role !== 'admin') {
            $this->error($this->option('keep')
                ? 'No Admin/Dean account has the email ' . $this->option('keep') . '.'
                : 'No Admin/Dean account found. Pass --keep=EMAIL of the account to keep.');
            return self::FAILURE;
        }

        $tables = array_values(array_filter(self::CLEAR_TABLES, fn ($t) => DB::getSchemaBuilder()->hasTable($t)));
        $otherVersions = DB::table('file_versions')->where('versionable_type', '!=', SystemDocument::class);

        $this->info('Account kept: ' . $keep->name . ' <' . $keep->email . '> (Admin/Dean)');
        $this->line('Accounts to remove: ' . User::where('id', '!=', $keep->id)->count());
        $rows = [];
        foreach ($tables as $t) {
            $rows[] = [$t, DB::table($t)->count()];
        }
        $rows[] = ['file_versions (not System CMS)', (clone $otherVersions)->count()];
        $this->table(['Records to remove', 'Rows'], $rows);
        $this->line('Upload folders to empty: ' . implode(', ', self::CLEAR_FOLDERS));
        $this->line('Kept: settings, System CMS, template types, roles and permissions, programs, courses and outcomes.');

        if (!$this->option('force')) {
            $this->warn('Nothing was changed. Run again with --force to remove the data above.');
            return self::SUCCESS;
        }

        $versionFiles = (clone $otherVersions)->pluck('file_path')->all();

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $t) {
                DB::table($t)->delete();
            }
            (clone $otherVersions)->delete();
            // What stays (System CMS documents, program and course outcomes) now belongs to the
            // kept account, so nothing points at a removed one.
            DB::table('system_documents')->update(['created_by' => $keep->id]);
            DB::table('system_documents')->where('last_edited_by', '!=', $keep->id)->update(['last_edited_by' => null]);
            DB::table('program_outcomes')->update(['created_by' => $keep->id]);
            DB::table('course_outcomes')->update(['created_by' => $keep->id]);
            DB::table('file_versions')->where('versionable_type', SystemDocument::class)->where('edited_by', '!=', $keep->id)->update(['edited_by' => null]);
            DB::table('user_programs')->where('user_id', '!=', $keep->id)->delete();
            DB::table('users')->where('id', '!=', $keep->id)->delete();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $public = Storage::disk('public');
        foreach (self::CLEAR_FOLDERS as $folder) {
            $public->deleteDirectory($folder);
        }
        foreach ($versionFiles as $path) {
            $public->delete($path);
        }
        foreach (['file-previews', 'print-preview'] as $folder) {
            Storage::disk('local')->deleteDirectory($folder);
        }
        $this->callSilently('cache:clear');

        $this->info('Done. Only ' . $keep->email . ' remains; sign in with it to add the real accounts.');

        return self::SUCCESS;
    }
}
