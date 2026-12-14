<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Organization\EmployeeProfile::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()\-.\s\d]{7,20}$/'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'reporting_manager_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'work_schedule_id' => ['nullable', 'integer', 'exists:work_schedules,id'],
            'joining_date' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(['active', 'inactive', 'on_leave', 'terminated'])],
            'skills' => ['nullable', 'string', 'max:1000'],
            'emergency_name' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'emergency_relationship' => ['nullable', 'string', 'max:100'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
