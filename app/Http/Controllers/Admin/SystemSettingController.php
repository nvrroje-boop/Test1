<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationRule;
use App\Services\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index(SystemSettingService $settingService): View
    {
        $settingService->seedDefaults();

        $settings = [];
        foreach ($settingService->defaults() as $key => $default) {
            $settings[$key] = $settingService->get($key, $default);
        }

        return view('admin.settings.index', [
            'settings' => $settings,
            'notificationRules' => NotificationRule::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SystemSettingService $settingService): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.attendance.threshold.absence_alert' => ['required', 'integer', 'min:1', 'max:20'],
            'settings.attendance.qr.expiration_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'settings.clearance.auto_review_required_absences' => ['required', 'integer', 'min:0', 'max:20'],
            'settings.notifications.event_reminder_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'notification_rules' => ['nullable', 'array'],
            'notification_rules.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $settingService->set($key, $value, str_starts_with($key, 'notifications.') ? 'notifications' : 'workflow');
        }

        $rulePayloads = $validated['notification_rules'] ?? [];
        foreach ($rulePayloads as $ruleId => $payload) {
            $rule = NotificationRule::query()->find($ruleId);
            if ($rule === null) {
                continue;
            }
            $rule->is_active = (bool) ($payload['is_active'] ?? false);
            $rule->save();
        }

        return back()->with('success', 'System settings updated.');
    }
}

