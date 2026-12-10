<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('permissions')->where('permission_code', 'guardian.progress.view')->exists()) {
            DB::table('permissions')->insert(['permission_code' => 'guardian.progress.view', 'permission_name' => 'Melihat progres anak yang terhubung', 'module_name' => 'GUARDIAN']);
        }
        $roleId = DB::table('roles')->where('role_code', 'PARENT')->value('role_id');
        $permissionId = DB::table('permissions')->where('permission_code', 'guardian.progress.view')->value('permission_id');
        if ($roleId && $permissionId && !DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists()) {
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        // Parent progress stays relation-scoped if role setup is rolled back.
    }
};
