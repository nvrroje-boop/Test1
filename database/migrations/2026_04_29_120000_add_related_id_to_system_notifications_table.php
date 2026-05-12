<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_notifications')) {
            return;
        }

        Schema::table('system_notifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('system_notifications', 'related_id')) {
                $table->unsignedBigInteger('related_id')->nullable()->after('target_role');
            }
        });

        try {
            Schema::table('system_notifications', function (Blueprint $table): void {
                $table->index(['type', 'related_id']);
            });
        } catch (\Throwable) {
            // Index may already exist.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('system_notifications')) {
            return;
        }

        Schema::table('system_notifications', function (Blueprint $table): void {
            try {
                $table->dropIndex(['type', 'related_id']);
            } catch (\Throwable) {
                // Ignore if index does not exist.
            }

            if (Schema::hasColumn('system_notifications', 'related_id')) {
                $table->dropColumn('related_id');
            }
        });
    }
};
