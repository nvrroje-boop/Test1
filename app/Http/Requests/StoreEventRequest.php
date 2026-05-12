<?php

namespace App\Http\Requests;

use App\Support\PublicContentQuality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('event_title')) {
            $title = trim((string) $this->event_title);
            // Replace multiple punctuation with a single one to prevent "........"
            $title = preg_replace('/([.,!?_-])\1+/', '$1', $title);
            $this->merge(['event_title' => $title]);
        }
    }

    public function rules(): array
    {
        return [
            'event_title' => [
                'required',
                'string',
                'min:5',
                'max:255',
                'not_regex:/(.)\1{4,}/i', // Block 5+ consecutive identical characters
                'not_regex:/(..)\1{3,}/i', // Block repeating pairs like 'adadadad'
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PublicContentQuality::isMeaningful((string) $value, 2)) {
                        $fail('The event title looks like placeholder content. Please enter a meaningful title.');
                    }
                },
            ],
            'event_description' => [
                'required',
                'string',
                'min:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PublicContentQuality::isMeaningful((string) $value, 4)) {
                        $fail('The event description looks like placeholder content. Please enter meaningful details.');
                    }
                },
            ],
            'event_date' => ['required', 'date'],
            'event_time' => ['required', 'date_format:H:i'],
            'location' => ['required', 'string', 'max:255'],
            'visibility' => ['required', 'in:public,private'],
            'attendance_required' => ['nullable', 'boolean'],
            'attendance_time_in_starts_at' => ['nullable', 'date_format:H:i'],
            'attendance_time_in_ends_at' => ['nullable', 'date_format:H:i', 'after:attendance_time_in_starts_at'],
            'attendance_time_out_starts_at' => ['nullable', 'date_format:H:i', 'after:attendance_time_in_ends_at'],
            'attendance_time_out_ends_at' => ['nullable', 'date_format:H:i', 'after:attendance_time_out_starts_at'],
            'attendance_late_after' => ['nullable', 'date_format:H:i', 'after_or_equal:attendance_time_in_starts_at', 'before_or_equal:attendance_time_in_ends_at'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'created_by_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ];
    }
}
