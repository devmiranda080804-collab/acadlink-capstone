<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A faculty member's template copies ("Make a copy") are archived instead of deleted, so the
// record and file are kept and can be restored (panel comment, CAPS2 Phase 1, Minor #2).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_modules', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('content_modules', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
