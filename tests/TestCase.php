<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        Schema::create('institutions', function (Blueprint $t) { $t->id('institution_id'); $t->string('institution_name')->nullable(); });
        Schema::create('education_levels', function (Blueprint $t) { $t->id('education_level_id'); $t->string('level_name')->nullable(); });
        Schema::create('classes', function (Blueprint $t) { $t->id('class_id'); $t->string('class_name')->nullable(); $t->unsignedBigInteger('education_level_id')->nullable(); $t->unsignedBigInteger('homeroom_teacher_id')->nullable(); });
        Schema::create('users', function (Blueprint $t) {
            $t->id('user_id'); $t->unsignedBigInteger('institution_id')->nullable(); $t->unsignedBigInteger('class_id')->nullable(); $t->string('profile_photo_path')->nullable(); $t->string('full_name'); $t->string('username')->unique();
            $t->string('email')->nullable(); $t->string('password_hash'); $t->string('user_type'); $t->string('account_status'); $t->string('consent_status')->nullable();
            $t->timestamps();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id('role_id'); $t->string('role_code')->unique(); $t->string('role_name'); });
        Schema::create('permissions', function (Blueprint $t) { $t->id('permission_id'); $t->string('permission_code')->unique(); });
        Schema::create('user_roles', function (Blueprint $t) { $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('role_id'); });
        Schema::create('role_permissions', function (Blueprint $t) { $t->unsignedBigInteger('role_id'); $t->unsignedBigInteger('permission_id'); });
        Schema::create('report_categories', function (Blueprint $t) { $t->id('category_id'); $t->string('category_name'); });
        Schema::create('bullying_reports', function (Blueprint $t) {
            $t->id('report_id'); $t->string('report_number'); $t->unsignedBigInteger('institution_id'); $t->unsignedBigInteger('reporter_user_id')->nullable();
            $t->string('reporter_mode'); $t->unsignedBigInteger('category_id'); $t->text('narrative'); $t->string('urgency'); $t->string('report_status');
            $t->boolean('safety_concern'); $t->timestamp('submitted_at')->nullable(); $t->timestamp('incident_date')->nullable(); $t->string('incident_location')->nullable(); $t->unsignedBigInteger('assigned_officer_id')->nullable(); $t->timestamp('updated_at')->nullable();
        });
        Schema::create('case_assignments', function (Blueprint $t) { $t->unsignedBigInteger('report_id'); $t->unsignedBigInteger('officer_id'); $t->string('assignment_status'); });
        Schema::create('guardian_links', function (Blueprint $t) { $t->id('guardian_link_id'); $t->unsignedBigInteger('student_user_id'); $t->unsignedBigInteger('guardian_user_id'); $t->string('relationship_type'); $t->boolean('consent_for_child')->default(false); $t->timestamp('verified_at')->nullable(); });
        Schema::create('consent_records', function (Blueprint $t) { $t->id('consent_record_id'); $t->unsignedBigInteger('subject_user_id'); $t->unsignedBigInteger('recorded_by_user_id')->nullable(); $t->string('consent_type'); $t->string('purpose'); $t->string('policy_version'); $t->string('status'); $t->string('legal_basis'); $t->string('source')->nullable(); $t->text('metadata')->nullable(); $t->timestamp('recorded_at')->nullable(); $t->timestamp('withdrawn_at')->nullable(); });
        Schema::create('case_actions', function (Blueprint $t) { $t->unsignedBigInteger('report_id'); $t->unsignedBigInteger('actor_id'); $t->string('action_type'); $t->text('action_description'); $t->timestamp('action_date'); $t->string('visibility'); });
        Schema::create('report_evidence', function (Blueprint $t) { $t->id('evidence_id'); $t->unsignedBigInteger('report_id'); $t->string('evidence_type'); $t->string('original_filename')->nullable(); $t->unsignedBigInteger('uploaded_by')->nullable(); $t->timestamp('uploaded_at')->nullable(); $t->string('access_level')->nullable(); $t->string('file_path'); });
        Schema::create('data_access_logs', function (Blueprint $t) {
            $t->id('access_log_id'); $t->unsignedBigInteger('user_id')->nullable(); $t->unsignedBigInteger('institution_id')->nullable(); $t->string('role_code')->nullable();
            $t->string('event_name'); $t->string('entity_name'); $t->unsignedBigInteger('entity_id')->nullable(); $t->string('outcome')->default('SUCCESS'); $t->string('purpose');
            $t->string('ip_address')->nullable(); $t->string('user_agent')->nullable(); $t->timestamp('created_at')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id('audit_id'); $t->unsignedBigInteger('user_id')->nullable(); $t->string('action_name'); $t->string('entity_name');
            $t->unsignedBigInteger('entity_id')->nullable(); $t->string('ip_address')->nullable(); $t->string('user_agent')->nullable();
            $t->text('details')->nullable(); $t->timestamp('created_at')->nullable();
        });
    }
}
