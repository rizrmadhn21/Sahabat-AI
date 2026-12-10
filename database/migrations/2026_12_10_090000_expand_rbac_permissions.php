<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            ['learning.take', 'Mengikuti kuis dan simulasi', 'LEARNING'],
            ['ambassador.join', 'Bergabung ke program duta', 'AMBASSADOR'],
            ['mission.submit', 'Mengajukan misi sosial', 'MISSION'],
            ['mission.review', 'Meninjau misi siswa', 'MISSION'],
            ['class.monitor', 'Memantau kelas dan pembelajaran', 'CLASS'],
            ['case.assigned.view', 'Melihat kasus yang ditugaskan', 'CASE'],
            ['support.manage', 'Mengelola sesi dukungan', 'SUPPORT'],
            ['referral.manage', 'Mengelola rujukan kasus', 'CASE'],
            ['campaign.view', 'Melihat kampanye', 'CAMPAIGN'],
            ['campaign.manage', 'Mengelola kampanye institusi', 'CAMPAIGN'],
            ['class.manage', 'Mengelola kelas institusi', 'CLASS'],
            ['role.manage', 'Mengelola role dan hak akses', 'ACCESS'],
            ['content.review', 'Meninjau dan mengelola konten', 'CONTENT'],
            ['mission.manage', 'Mengelola misi institusi', 'MISSION'],
            ['report.analytics', 'Melihat statistik laporan agregat', 'REPORT'],
            ['analytics.class', 'Melihat analitik kelas', 'ANALYTICS'],
            ['analytics.case', 'Melihat analitik kasus dalam cakupan', 'ANALYTICS'],
            ['analytics.institution', 'Melihat analitik institusi', 'ANALYTICS'],
            ['survey.manage', 'Mengelola survei institusi', 'SURVEY'],
            ['notification.manage', 'Mengelola pengumuman institusi', 'NOTIFICATION'],
            ['audit.view', 'Melihat audit log sesuai kewenangan', 'AUDIT'],
            ['platform.manage', 'Mengelola konfigurasi platform', 'PLATFORM'],
            ['analytics.global', 'Melihat analitik agregat global', 'ANALYTICS'],
            ['security.monitor', 'Memantau keamanan platform', 'SECURITY'],
        ];

        foreach ($permissions as [$code, $name, $module]) {
            if (!DB::table('permissions')->where('permission_code', $code)->exists()) {
                DB::table('permissions')->insert(['permission_code' => $code, 'permission_name' => $name, 'module_name' => $module]);
            }
        }

        $rolePermissions = [
            'STUDENT' => ['learning.view', 'learning.take', 'ambassador.join', 'mission.submit', 'report.create'],
            'TEACHER' => ['learning.view', 'class.monitor', 'mission.review', 'report.create', 'campaign.view', 'analytics.class'],
            'LECTURER' => ['learning.view', 'class.monitor', 'mission.review', 'report.create', 'campaign.view', 'analytics.class'],
            'PARENT' => ['learning.view', 'report.create', 'campaign.view'],
            'COUNSELOR' => ['report.review', 'case.assigned.view', 'support.manage', 'referral.manage', 'analytics.case'],
            'CASE_OFFICER' => ['report.review', 'case.manage', 'case.assigned.view', 'referral.manage', 'analytics.case'],
            'INSTITUTION_ADMIN' => ['dashboard.view', 'user.manage', 'role.manage', 'class.manage', 'learning.manage', 'content.review', 'mission.manage', 'mission.review', 'campaign.manage', 'campaign.view', 'report.analytics', 'analytics.institution', 'survey.manage', 'notification.manage', 'audit.view'],
            'PLATFORM_ADMIN' => ['user.manage', 'role.manage', 'platform.manage', 'analytics.global', 'audit.view', 'content.review', 'security.monitor'],
        ];

        foreach ($rolePermissions as $roleCode => $permissionCodes) {
            $roleId = DB::table('roles')->where('role_code', $roleCode)->value('role_id');
            if (!$roleId) continue;
            foreach ($permissionCodes as $permissionCode) {
                $permissionId = DB::table('permissions')->where('permission_code', $permissionCode)->value('permission_id');
                if ($permissionId && !DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists()) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
            }
        }

        $teacherRoleId = DB::table('roles')->where('role_code', 'TEACHER')->value('role_id');
        $manageLearningId = DB::table('permissions')->where('permission_code', 'learning.manage')->value('permission_id');
        if ($teacherRoleId && $manageLearningId) {
            DB::table('role_permissions')->where('role_id', $teacherRoleId)->where('permission_id', $manageLearningId)->delete();
        }
    }

    public function down(): void
    {
        // Retain permission records and assignments to avoid breaking grants made later.
    }
};
