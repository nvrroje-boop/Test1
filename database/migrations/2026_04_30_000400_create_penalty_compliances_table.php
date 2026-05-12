<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penalty_compliances')) {
            Schema::create('penalty_compliances', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->foreignId('penalty_rule_id')->nullable()->constrained('penalty_rules')->nullOnDelete();
                $table->unsignedInteger('absence_count')->default(0);
                $table->text('penalty_description')->nullable();
                $table->enum('status', ['pending', 'completed', 'rejected'])->default('pending');
                $table->string('proof_path')->nullable();
                $table->timestamp('proof_submitted_at')->nullable();
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'semester_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penalty_compliances');
    }
};
