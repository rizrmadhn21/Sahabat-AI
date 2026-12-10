<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mission_submissions', function (Blueprint $table) {
            $table->text('review_note')->nullable()->after('submission_note');
        });
    }

    public function down(): void
    {
        Schema::table('mission_submissions', function (Blueprint $table) {
            $table->dropColumn('review_note');
        });
    }
};
