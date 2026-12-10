<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_access_logs')) {
            Schema::create('data_access_logs', function (Blueprint $table) {
                $table->bigIncrements('access_log_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('institution_id')->nullable();
                $table->string('event_name', 100);
                $table->string('entity_name', 100);
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('purpose', 180);
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete();
                $table->foreign('institution_id')->references('institution_id')->on('institutions')->nullOnDelete();
                $table->index(['entity_name', 'entity_id', 'created_at'], 'data_access_entity_created_idx');
                $table->index(['user_id', 'created_at'], 'data_access_user_created_idx');
                $table->index(['institution_id', 'created_at'], 'data_access_institution_created_idx');
            });
        }
    }

    public function down(): void
    {
        // Keep sensitive-access evidence available if application code is rolled back.
    }
};
