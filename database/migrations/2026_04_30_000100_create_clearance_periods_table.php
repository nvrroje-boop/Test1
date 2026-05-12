<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clearance_periods')) {
            Schema::create('clearance_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clearance_periods');
    }
};
