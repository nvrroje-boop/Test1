<?php

namespace App\Services;

use App\Models\Event;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SystemNotificationService
{
    public function queryForUser(User $user): Builder
    {
        return SystemNotification::query()
            ->visibleToUser($user)
            ->select('system_notifications.*')
            ->leftJoin('notification_read_receipts', function ($join) use ($user) {
                $join->on('system_notifications.id', '=', 'notification_read_receipts.notification_id')
                    ->where('notification_read_receipts.user_id', '=', $user->id);
            })
            ->selectRaw('
                CASE 
                    WHEN system_notifications.user_id IS NOT NULL THEN (system_notifications.read_at IS NOT NULL)
                    ELSE (notification_read_receipts.read_at IS NOT NULL)
                END as is_read_computed
            ')
            ->orderByDesc('system_notifications.created_at');
    }

    public function unreadCountForUser(User $user): int
    {
        return $this->queryForUser($user)
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('system_notifications.user_id')
                        ->whereNull('system_notifications.read_at');
                })->orWhere(function ($q) {
                    $q->whereNull('system_notifications.user_id')
                        ->whereNull('notification_read_receipts.read_at');
                });
            })
            ->count();
    }

    public function latestForUser(User $user, int $limit = 5): Collection
    {
        return $this->queryForUser($user)
            ->limit($limit)
            ->get();
    }

    public function createForUser(
        User $user,
        string $title,
        string $message,
        string $type = 'system',
        ?string $link = null,
        ?Event $event = null,
        ?int $relatedId = null,
    ): SystemNotification {
        return SystemNotification::query()->create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'target_role' => $this->normalizeTargetRole($user->notificationRoleKey()),
            'related_id' => $relatedId,
            'event_id' => $event?->id,
            'link' => $link,
        ]);
    }

    public function createForUsers(
        iterable $users,
        string $title,
        string $message,
        string $type = 'system',
        ?string $link = null,
        ?Event $event = null,
        ?int $relatedId = null,
    ): void {
        foreach ($users as $user) {
            if (! $user instanceof User) {
                continue;
            }

            $this->createForUser($user, $title, $message, $type, $link, $event, $relatedId);
        }
    }

    public function broadcastToRole(
        string $role,
        string $title,
        string $message,
        string $type = 'system',
        ?string $link = null,
        ?Event $event = null,
        ?int $relatedId = null,
    ): SystemNotification {
        return SystemNotification::query()->create([
            'user_id' => null,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'target_role' => $this->normalizeTargetRole($role),
            'related_id' => $relatedId,
            'event_id' => $event?->id,
            'link' => $link,
        ]);
    }

    public function markRead(User $user, SystemNotification $notification): bool
    {
        if (! $this->canView($user, $notification)) {
            return false;
        }

        if ($notification->user_id !== null) {
            if ($notification->read_at === null) {
                $notification->forceFill(['read_at' => now()])->save();
            }
        } else {
            \Illuminate\Support\Facades\DB::table('notification_read_receipts')->updateOrInsert(
                ['user_id' => $user->id, 'notification_id' => $notification->id],
                ['read_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return true;
    }

    public function markAllRead(User $user): void
    {
        // 1. Mark individual ones
        SystemNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // 2. Mark broadcast ones by creating receipts
        $broadcastIds = SystemNotification::query()
            ->visibleToUser($user)
            ->whereNull('user_id')
            ->whereNotExists(function ($query) use ($user) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('notification_read_receipts')
                    ->whereColumn('notification_read_receipts.notification_id', 'system_notifications.id')
                    ->where('notification_read_receipts.user_id', $user->id);
            })
            ->pluck('id');

        foreach ($broadcastIds as $id) {
            \Illuminate\Support\Facades\DB::table('notification_read_receipts')->insert([
                'user_id' => $user->id,
                'notification_id' => $id,
                'read_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function markUnread(User $user, SystemNotification $notification): bool
    {
        if (! $this->canView($user, $notification)) {
            return false;
        }

        if ($notification->user_id !== null) {
            if ($notification->read_at !== null) {
                $notification->forceFill(['read_at' => null])->save();
            }
        } else {
            \Illuminate\Support\Facades\DB::table('notification_read_receipts')
                ->where('user_id', $user->id)
                ->where('notification_id', $notification->id)
                ->delete();
        }

        return true;
    }

    public function canView(User $user, SystemNotification $notification): bool
    {
        if ((int) $notification->user_id === (int) $user->id) {
            return true;
        }

        return $notification->user_id === null
            && in_array($notification->target_role, [null, 'all', $this->normalizeTargetRole($user->notificationRoleKey())], true);
    }

    private function normalizeTargetRole(?string $role): ?string
    {
        if ($role === null || $role === '') {
            return null;
        }

        $normalized = strtolower(trim($role));

        return match ($normalized) {
            'all', '*' => 'all',
            'admin', 'administrator' => 'admin',
            'student', 'students' => 'student',
            'officer', 'ssg', 'ssg officer', 'ssg_officer' => 'ssg',
            default => $normalized,
        };
    }
}
