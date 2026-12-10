<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['learning_modules', 'learning_contents', 'missions'] as $tableName) {
            if (!Schema::hasColumn($tableName, 'institution_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('institution_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        // Preserve institution ownership data if this migration is rolled back.
    }
};
