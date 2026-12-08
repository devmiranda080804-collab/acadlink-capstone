<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// When a template was sent to the Dean, for the Secretary's Submission Tracking page. A draft
// edited in the system is sent later than it was made, so created_at can't stand in for it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_documents', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('status');
        });

        // Templates already sent: their upload time is the closest record there is.
        DB::table('template_documents')->where('status', '!=', 'draft')->update(['submitted_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('template_documents', function (Blueprint $table) {
            $table->dropColumn('submitted_at');
        });
    }
};
