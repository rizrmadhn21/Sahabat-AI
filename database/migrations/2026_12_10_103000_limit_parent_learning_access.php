<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleId = DB::table('roles')->where('role_code', 'PARENT')->value('role_id');
        $permissionId = DB::table('permissions')->where('permission_code', 'learning.view')->value('permission_id');
        if ($roleId && $permissionId) DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->delete();
    }

    public function down(): void
    {
        // Parent access remains limited to linked-child progress for data privacy.
    }
};
