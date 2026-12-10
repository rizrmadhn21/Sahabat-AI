<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_access_logs')) {
            Schema::table('data_access_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('data_access_logs', 'role_code')) $table->string('role_code', 40)->nullable()->after('institution_id');
                if (!Schema::hasColumn('data_access_logs', 'outcome')) $table->string('outcome', 20)->default('SUCCESS')->after('entity_id');
            });
        }

        if (Schema::hasTable('permissions') && !DB::table('permissions')->where('permission_code', 'reporter.identity.view')->exists()) {
            DB::table('permissions')->insert(['permission_code' => 'reporter.identity.view', 'permission_name' => 'Melihat identitas pelapor berwenang', 'module_name' => 'REPORT_SENSITIVE']);
        }
        $officerId = DB::table('roles')->where('role_code', 'CASE_OFFICER')->value('role_id');
        $permissionId = DB::table('permissions')->where('permission_code', 'reporter.identity.view')->value('permission_id');
        if ($permissionId && $officerId) DB::table('role_permissions')->where('permission_id', $permissionId)->where('role_id', '<>', $officerId)->delete();
        if ($officerId && $permissionId && !DB::table('role_permissions')->where('role_id', $officerId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permissions')->insert(['role_id' => $officerId, 'permission_id' => $permissionId]);
        }

        if (!Schema::hasTable('consent_records')) {
            Schema::create('consent_records', function (Blueprint $table) {
                $table->bigIncrements('consent_record_id');
                $table->unsignedBigInteger('subject_user_id');
                $table->unsignedBigInteger('recorded_by_user_id')->nullable();
                $table->string('consent_type', 60);
                $table->string('purpose', 255);
                $table->string('policy_version', 40);
                $table->string('status', 20);
                $table->string('legal_basis', 60)->default('CONSENT');
                $table->string('source', 60)->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('recorded_at')->useCurrent();
                $table->timestamp('withdrawn_at')->nullable();
                $table->foreign('subject_user_id')->references('user_id')->on('users')->restrictOnDelete();
                $table->foreign('recorded_by_user_id')->references('user_id')->on('users')->nullOnDelete();
                $table->index(['subject_user_id', 'consent_type', 'recorded_at'], 'consent_subject_type_date_idx');
            });
        }

        // Make interrupted/older installations converge safely without dropping consent data.
        $foreignKeys = DB::select("SELECT COLUMN_NAME, DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r USING (CONSTRAINT_SCHEMA, CONSTRAINT_NAME, TABLE_NAME) WHERE k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = 'consent_records' AND k.REFERENCED_TABLE_NAME = 'users'");
        $recordedBy = collect($foreignKeys)->firstWhere('COLUMN_NAME', 'recorded_by_user_id');
        if (!$recordedBy) {
            Schema::table('consent_records', function (Blueprint $table) {
                $table->foreign('recorded_by_user_id', 'consent_record_actor_fk')->references('user_id')->on('users')->nullOnDelete();
            });
        }
        $subject = collect($foreignKeys)->firstWhere('COLUMN_NAME', 'subject_user_id');
        if ($subject && strtoupper($subject->DELETE_RULE) !== 'RESTRICT') {
            Schema::table('consent_records', function (Blueprint $table) {
                $table->dropForeign('consent_records_subject_user_id_foreign');
                $table->foreign('subject_user_id', 'consent_record_subject_fk')->references('user_id')->on('users')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Consent and sensitive-access history are retained for auditability.
    }
};
