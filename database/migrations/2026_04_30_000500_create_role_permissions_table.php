<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('permission_name', 120);
            $table->timestamps();

            $table->unique(['role_id', 'permission_name']);
        });

        $permissions = [
            'manage_students',
            'manage_announcements',
            'manage_events',
            'manage_attendance',
            'manage_reports',
            'review_penalty_compliance',
            'manage_academic_timeline',
            'manage_concerns',
            'manage_password_reset_requests',
        ];

        $now = now();
        $roles = DB::table('roles')->select('id', 'role_name')->get();

        foreach ($roles as $role) {
            $roleName = strtolower((string) ($role->role_name ?? ''));
            $assign = match ($roleName) {
                'admin' => $permissions,
                'officer', 'ssg officer' => [
                    'manage_announcements',
                    'manage_events',
                    'manage_attendance',
                    'manage_reports',
                    'manage_concerns',
                ],
                default => [],
            };

            foreach ($assign as $permission) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_name' => $permission],
                    ['created_at' => $now, 'updated_at' => $now],
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};

