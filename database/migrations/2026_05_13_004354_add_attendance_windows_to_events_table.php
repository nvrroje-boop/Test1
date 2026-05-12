<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dateTime('time_in_start')->nullable()->after('event_date');
            $table->dateTime('time_in_end')->nullable()->after('time_in_start');
            $table->dateTime('time_out_start')->nullable()->after('time_in_end');
            $table->dateTime('time_out_end')->nullable()->after('time_out_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['time_in_start', 'time_in_end', 'time_out_start', 'time_out_end']);
        });
    }
};
