<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('case_safety_assessments')) {
            Schema::create('case_safety_assessments', function (Blueprint $table) {
                $table->bigIncrements('assessment_id');
                $table->unsignedBigInteger('report_id');
                $table->unsignedBigInteger('counselor_id');
                $table->enum('risk_level', ['LOW', 'MODERATE', 'HIGH', 'IMMEDIATE']);
                $table->text('assessment_notes');
                $table->text('protection_actions')->nullable();
                $table->timestamp('assessed_at')->useCurrent();
                $table->foreign('report_id')->references('report_id')->on('bullying_reports')->cascadeOnDelete();
                $table->foreign('counselor_id')->references('user_id')->on('users');
                $table->index(['report_id', 'counselor_id']);
            });
        }
    }

    public function down(): void
    {
        // Preserve confidential safeguarding records when reverting app code.
    }
};
