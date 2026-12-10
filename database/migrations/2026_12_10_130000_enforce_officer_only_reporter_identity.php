<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')->where('permission_code', 'reporter.identity.view')->value('permission_id');
        $officerId = DB::table('roles')->where('role_code', 'CASE_OFFICER')->value('role_id');
        if (!$permissionId || !$officerId) return;
        DB::table('role_permissions')->where('permission_id', $permissionId)->where('role_id', '<>', $officerId)->delete();
        if (!DB::table('role_permissions')->where('permission_id', $permissionId)->where('role_id', $officerId)->exists()) {
            DB::table('role_permissions')->insert(['permission_id' => $permissionId, 'role_id' => $officerId]);
        }
    }

    public function down(): void
    {
        // Keep the restrictive grant to avoid broadening sensitive identity access on rollback.
    }
};
