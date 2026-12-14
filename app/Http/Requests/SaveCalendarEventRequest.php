<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['nullable', Rule::in(['meeting', 'deadline', 'milestone', 'leave', 'reminder', 'other'])],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'time' => ['nullable', 'string', 'max:50'],
            'all_day' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'visibility' => ['nullable', Rule::in(['private', 'team', 'department', 'company'])],
            'recurrence_rule' => ['nullable', 'string', 'max:50'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['integer', 'exists:employee_profiles,id'],
            'reminder_minutes' => ['nullable', 'integer', Rule::in([0, 5, 15, 30, 60, 1440])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $data = $validator->getData();
            $startDate = $data['start_date'] ?? $data['date'] ?? null;
            $endDate = $data['end_date'] ?? $data['date'] ?? $startDate;
            if (! $startDate || ! $endDate) {
                return;
            }
            if (! empty($data['all_day'])) {
                return;
            }
            $startTime = $data['start_time'] ?? '00:00';
            $endTime = $data['end_time'] ?? null;
            // Legacy "10:00 - 11:00" single-field format.
            if (! $endTime && ! empty($data['time']) && str_contains($data['time'], '-')) {
                $endTime = trim(explode('-', $data['time'], 2)[1]);
            }
            $endTime = $endTime ?: '23:59';
            if (strtotime("$startDate $startTime") >= strtotime("$endDate $endTime")) {
                $validator->errors()->add('end_time', 'End date/time must be after the start.');
            }
        });
    }
}
