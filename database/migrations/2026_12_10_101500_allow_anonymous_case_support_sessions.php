<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_sessions') && Schema::hasColumn('support_sessions', 'user_id')) {
            DB::statement('ALTER TABLE support_sessions MODIFY user_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        // Keep anonymous support records valid when rolling back application code.
    }
};
