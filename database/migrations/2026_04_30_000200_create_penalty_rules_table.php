<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penalty_rules')) {
            Schema::create('penalty_rules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
                $table->unsignedInteger('min_absences');
                $table->unsignedInteger('max_absences');
                $table->string('severity_level', 20)->nullable();
                $table->text('penalty_description');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penalty_rules');
    }
};
