<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:65000'],
            'category' => ['nullable', Rule::in(['Personal', 'Shared', 'Team', 'Project'])],
            'tags' => ['nullable', 'string', 'max:500'],
            'visibility' => ['nullable', Rule::in(['private', 'selected', 'team', 'department', 'project', 'company'])],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
        ];
    }
}
