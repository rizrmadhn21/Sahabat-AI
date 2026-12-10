<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('permission_code', 'case.assign')->value('permission_id');
        if (!$permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'permission_code' => 'case.assign',
                'permission_name' => 'Menugaskan kasus kepada petugas',
                'module_name' => 'CASE',
            ]);
        }

        $roleId = DB::table('roles')->where('role_code', 'CASE_OFFICER')->value('role_id');
        if ($roleId && !DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        // Keep the permission grant so assignment history is not invalidated.
    }
};
