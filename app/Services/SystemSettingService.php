<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Arr;

class SystemSettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = SystemSetting::query()->where('key', $key)->first();
        if ($setting === null) {
            return $default;
        }

        return Arr::get($setting->value ?? [], 'value', $default);
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group_name' => $group,
                'value' => ['value' => $value],
            ],
        );
    }

    public function defaults(): array
    {
        return [
            'attendance.threshold.absence_alert' => 3,
            'attendance.qr.expiration_seconds' => 10,
            'clearance.auto_review_required_absences' => 1,
            'notifications.event_reminder_hours' => 24,
        ];
    }

    public function seedDefaults(): void
    {
        foreach ($this->defaults() as $key => $value) {
            if (SystemSetting::query()->where('key', $key)->doesntExist()) {
                $this->set($key, $value, str_starts_with($key, 'notifications.') ? 'notifications' : 'workflow');
            }
        }
    }
}

