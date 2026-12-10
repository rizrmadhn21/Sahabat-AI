<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('permissions')->where('permission_code', 'ai.escalation.view')->exists()) {
            DB::table('permissions')->insert(['permission_code' => 'ai.escalation.view', 'permission_name' => 'Meninjau eskalasi dukungan AI', 'module_name' => 'AI_CARE']);
        }
        $grants = [
            'STUDENT' => ['campaign.view'],
            'COUNSELOR' => ['learning.view', 'campaign.view', 'report.create', 'ai.escalation.view'],
            'CASE_OFFICER' => ['learning.view', 'campaign.view', 'report.create'],
            'PARENT' => ['learning.view'],
        ];
        foreach ($grants as $roleCode => $codes) {
            $roleId = DB::table('roles')->where('role_code', $roleCode)->value('role_id');
            if (!$roleId) continue;
            foreach ($codes as $code) {
                $permissionId = DB::table('permissions')->where('permission_code', $code)->value('permission_id');
                if ($permissionId && !DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists()) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
            }
        }
    }

    public function down(): void
    {
        // Grants are retained so new workspaces are not unintentionally locked out.
    }
};
