<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 160);
            $table->string('trigger_type', 60);
            $table->json('conditions')->nullable();
            $table->string('target_role', 40)->nullable();
            $table->string('title_template', 200);
            $table->text('message_template');
            $table->string('link_route', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('notification_rules')->insert([
            [
                'code' => 'event_reminder_24h',
                'name' => 'Event reminder (24h)',
                'trigger_type' => 'event_reminder',
                'conditions' => json_encode(['hours_before' => 24]),
                'target_role' => 'student',
                'title_template' => 'Event Reminder',
                'message_template' => 'Reminder: {{event_title}} starts on {{event_date}} at {{event_time}}.',
                'link_route' => 'student.events.show',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'absence_threshold_alert',
                'name' => 'Absence threshold alert',
                'trigger_type' => 'absence_threshold',
                'conditions' => json_encode(['min_absences' => 3]),
                'target_role' => 'admin',
                'title_template' => 'Absence threshold reached',
                'message_template' => '{{student_name}} now has {{absence_count}} absences this semester.',
                'link_route' => 'admin.reports.index',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_rules');
    }
};

