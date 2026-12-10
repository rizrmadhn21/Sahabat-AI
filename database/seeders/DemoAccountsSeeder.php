<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing']) || !filter_var(env('SAHABAT_DEMO_SEED', false), FILTER_VALIDATE_BOOL)) {
            throw new \RuntimeException('Demo seeder hanya dapat dijalankan pada local/testing dengan SAHABAT_DEMO_SEED=true.');
        }

        DB::transaction(function () {
            $now = now();
            $institutionId = DB::table('institutions')->where('institution_code', 'DEMO-SAHABAT')->value('institution_id');
            if (!$institutionId) $institutionId = DB::table('institutions')->insertGetId([
                'institution_code' => 'DEMO-SAHABAT', 'institution_name' => 'Sekolah Demo Sahabat', 'institution_type' => 'SMP',
                'city' => 'Kota Harmoni', 'province' => 'Jawa Barat', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $levelId = DB::table('education_levels')->where('level_code', 'SMP')->value('education_level_id')
                ?: DB::table('education_levels')->orderBy('education_level_id')->value('education_level_id');
            if (!$levelId) throw new \RuntimeException('education_levels harus berisi setidaknya satu jenjang.');

            $classId = DB::table('classes')->where('institution_id', $institutionId)->where('class_name', 'Kelas Demo 8A')->value('class_id');
            if (!$classId) $classId = DB::table('classes')->insertGetId([
                'institution_id' => $institutionId, 'education_level_id' => $levelId, 'class_name' => 'Kelas Demo 8A',
                'academic_year' => date('Y') . '/' . (date('Y') + 1), 'created_at' => $now,
            ]);

            $accounts = [
                'student' => ['Demo Siswa', 'STUDENT', $institutionId, $classId],
                'teacher' => ['Demo Guru', 'TEACHER', $institutionId, $classId],
                'counselor' => ['Demo Konselor', 'COUNSELOR', $institutionId, null],
                'officer' => ['Demo Officer', 'CASE_OFFICER', $institutionId, null],
                'parent' => ['Demo Wali', 'PARENT', $institutionId, null],
                'admin' => ['Demo Admin Sekolah', 'INSTITUTION_ADMIN', $institutionId, null],
                'platform' => ['Demo Admin Platform', 'PLATFORM_ADMIN', null, null],
            ];
            $ids = [];
            foreach ($accounts as $key => [$name, $role, $orgId, $userClassId]) {
                $username = 'demo.' . $key;
                $userId = DB::table('users')->where('username', $username)->value('user_id');
                $values = [
                    'institution_id' => $orgId, 'class_id' => $userClassId, 'full_name' => $name, 'username' => $username,
                    'email' => $username . '@example.test', 'password_hash' => Hash::make('SahabatDemo!2026'),
                    'user_type' => $role, 'account_status' => 'ACTIVE',
                    'consent_status' => $role === 'STUDENT' ? 'GRANTED' : 'NOT_REQUIRED', 'updated_at' => $now,
                ];
                if ($userId) DB::table('users')->where('user_id', $userId)->update($values);
                else $userId = DB::table('users')->insertGetId($values + ['created_at' => $now]);
                $ids[$key] = $userId;

                $roleId = DB::table('roles')->where('role_code', $role)->value('role_id');
                if (!$roleId) throw new \RuntimeException("Role {$role} tidak ditemukan.");
                if (!DB::table('user_roles')->where('user_id', $userId)->where('role_id', $roleId)->exists()) {
                    DB::table('user_roles')->insert(['user_id' => $userId, 'role_id' => $roleId, 'assigned_by' => $ids['platform'] ?? null, 'assigned_at' => $now]);
                }
            }
            DB::table('classes')->where('class_id', $classId)->update(['homeroom_teacher_id' => $ids['teacher']]);

            DB::table('guardian_links')->updateOrInsert(
                ['student_user_id' => $ids['student'], 'guardian_user_id' => $ids['parent']],
                ['relationship_type' => 'PARENT', 'consent_for_child' => 1, 'verified_at' => $now]
            );
            if (DB::table('consent_records')->exists()) {
                $already = DB::table('consent_records')->where('subject_user_id', $ids['student'])->where('consent_type', 'GUARDIAN_PROCESSING')->where('status', 'GRANTED')->exists();
                if (!$already) DB::table('consent_records')->insert([
                    'subject_user_id' => $ids['student'], 'recorded_by_user_id' => $ids['parent'], 'consent_type' => 'GUARDIAN_PROCESSING',
                    'purpose' => 'Data simulasi akun demo.', 'policy_version' => 'demo-1', 'status' => 'GRANTED', 'legal_basis' => 'GUARDIAN_CONSENT',
                    'source' => 'DEMO_SEEDER', 'metadata' => json_encode(['synthetic' => true]), 'recorded_at' => $now,
                ]);
            }

            $module = DB::table('learning_modules')->where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $institutionId))->orderBy('sequence_no')->first(['module_id']);
            if ($module && !DB::table('learning_enrollments')->where('user_id', $ids['student'])->where('module_id', $module->module_id)->exists()) {
                DB::table('learning_enrollments')->insert(['user_id' => $ids['student'], 'module_id' => $module->module_id, 'progress_percent' => 25, 'enrollment_status' => 'IN_PROGRESS', 'started_at' => $now]);
            }

            $mission = DB::table('missions')->where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $institutionId))->first(['mission_id']);
            if ($mission && !DB::table('mission_submissions')->where('mission_id', $mission->mission_id)->where('user_id', $ids['student'])->exists()) {
                DB::table('mission_submissions')->insert(['mission_id' => $mission->mission_id, 'user_id' => $ids['student'], 'submission_note' => 'Contoh simulasi aktivitas pertemanan positif.', 'verification_status' => 'SUBMITTED', 'submitted_at' => $now]);
            }
            $campaign = DB::table('campaigns')->where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $institutionId))->first(['campaign_id']);
            if ($campaign) DB::table('campaign_participants')->insertOrIgnore(['campaign_id' => $campaign->campaign_id, 'user_id' => $ids['student'], 'participation_role' => 'PARTICIPANT', 'joined_at' => $now]);

            $categoryId = DB::table('report_categories')->value('category_id');
            if ($categoryId && !DB::table('bullying_reports')->where('report_number', 'SA-DEMO-CASE-0001')->exists()) {
                $reportId = DB::table('bullying_reports')->insertGetId([
                    'report_number' => 'SA-DEMO-CASE-0001', 'institution_id' => $institutionId, 'reporter_user_id' => null,
                    'reporter_mode' => 'ANONYMOUS', 'category_id' => $categoryId, 'narrative' => Crypt::encryptString(json_encode([
                        'narrative' => '[SIMULASI] Laporan fiktif untuk menguji alur penanganan. Tidak menggambarkan kejadian nyata.',
                        'incident_date' => null, 'incident_location' => 'Lokasi simulasi', 'reporter_type' => 'Saksi',
                    ], JSON_UNESCAPED_UNICODE)), 'urgency' => 'LOW', 'report_status' => 'UNDER_REVIEW', 'safety_concern' => 0,
                    'assigned_officer_id' => $ids['officer'], 'submitted_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('case_assignments')->insert(['report_id' => $reportId, 'officer_id' => $ids['officer'], 'assigned_by' => $ids['admin'], 'assignment_note' => 'Penugasan simulasi.', 'assigned_at' => $now, 'assignment_status' => 'ACTIVE']);
            }
        });
    }
}
