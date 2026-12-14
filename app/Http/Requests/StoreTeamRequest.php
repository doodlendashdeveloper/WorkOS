<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Organization\Team::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'code' => ['nullable', 'string', 'max:30', 'unique:teams,code'],
            'description' => ['nullable', 'string', 'max:2000'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'lead_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', 'exists:employee_profiles,id', 'distinct'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $lead = $this->input('lead_id');
            $dept = $this->input('department_id');
            if ($lead && $dept) {
                $leadDept = \App\Models\Organization\EmployeeProfile::where('id', $lead)->value('department_id');
                if ($leadDept && $leadDept != $dept) {
                    $v->errors()->add('lead_id', 'Team lead must belong to the selected department.');
                }
            }
        });
    }
}
