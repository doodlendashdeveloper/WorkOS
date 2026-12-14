<?php

namespace App\Http\Requests;

use App\Models\Organization\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $dept = $this->route('department');

        return $dept instanceof Department && ($this->user()?->can('update', $dept) ?? false);
    }

    public function rules(): array
    {
        /** @var Department $dept */
        $dept = $this->route('department');

        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('departments', 'name')->ignore($dept->id)],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($dept->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'head_id' => ['nullable', 'integer', 'exists:employee_profiles,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
