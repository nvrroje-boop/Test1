<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'semester_id')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->foreignId('semester_id')
                    ->nullable()
                    ->after('department_id')
                    ->constrained('semesters')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'semester_id')) {
            Schema::table('events', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['semester_id']);
                } catch (\Throwable) {
                    //
                }

                $table->dropColumn('semester_id');
            });
        }
    }
};
