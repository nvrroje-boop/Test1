<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clearance_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->string('status', 30)->default('for_review');
            $table->unsignedInteger('required_events')->default(0);
            $table->unsignedInteger('present_count')->default(0);
            $table->unsignedInteger('absence_count')->default(0);
            $table->string('attendance_rate', 10)->default('0%');
            $table->string('penalty_status', 30)->default('not_required');
            $table->boolean('clearance_mode')->default(false);
            $table->json('meta')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'semester_id']);
            $table->index(['semester_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clearance_evaluations');
    }
};

