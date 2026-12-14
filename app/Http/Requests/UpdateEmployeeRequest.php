<?php

namespace App\Http\Requests;

use App\Models\Organization\EmployeeProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof EmployeeProfile
            && ($this->user()?->can('update', $employee) ?? false);
    }

    public function rules(): array
    {
        /** @var EmployeeProfile $employee */
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+()\-.\s\d]{7,20}$/'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'team_id' => ['nullable', 'integer', 'exists:teams,id'],
            'reporting_manager_id' => [
                'nullable', 'integer', 'exists:employee_profiles,id',
                Rule::notIn([$employee->id]),
            ],
            'work_schedule_id' => ['nullable', 'integer', 'exists:work_schedules,id'],
            'joining_date' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(['active', 'inactive', 'on_leave', 'terminated'])],
            'skills' => ['nullable', 'string', 'max:1000'],
            'emergency_name' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'emergency_relationship' => ['nullable', 'string', 'max:100'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }
}
