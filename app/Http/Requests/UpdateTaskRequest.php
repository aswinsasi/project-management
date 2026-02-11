<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Manager can update any task, assigned user can update their own
        $user = $this->user();
        $task = $this->route('task');

        return $user->isAdmin()
            || $user->isManager()
            || $task->assigned_to === $user->id;
    }

    public function rules(): array
    {
        return [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status'      => ['sometimes', 'in:pending,in-progress,done'],
            'due_date'    => ['sometimes', 'required', 'date'],
            'assigned_to' => ['sometimes', 'exists:users,id'],
        ];
    }
}
