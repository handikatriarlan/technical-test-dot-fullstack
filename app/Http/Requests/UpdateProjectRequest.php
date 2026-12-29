<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $existingClientId = $project instanceof Project ? $project->client_id : null;

        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where(function (Builder $query) use ($existingClientId): void {
                    $query->whereNull('deleted_at');

                    if ($existingClientId !== null) {
                        $query->orWhere('id', $existingClientId);
                    }
                }),
            ],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'deadline' => ['required', 'date'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Please select a client for this project.',
            'client_id.integer' => 'Please select a valid client.',
            'client_id.exists' => 'The selected client is invalid or has been archived.',
            'name.required' => 'Please enter the project name.',
            'name.string' => 'Project name must be a valid text value.',
            'name.max' => 'Project name may not exceed 180 characters.',
            'description.string' => 'Project description must be a valid text value.',
            'description.max' => 'Project description may not exceed 5,000 characters.',
            'status.required' => 'Please select a project status.',
            'status.enum' => 'Please select a valid project status (Pending, In Progress, or Completed).',
            'progress.required' => 'Please enter the project progress.',
            'progress.integer' => 'Progress must be a whole number.',
            'progress.min' => 'Progress cannot be less than 0%.',
            'progress.max' => 'Progress cannot exceed 100%.',
            'deadline.required' => 'Please enter a target deadline.',
            'deadline.date' => 'Please enter a valid target deadline date.',
            'budget.numeric' => 'Budget must be a valid numeric amount.',
            'budget.min' => 'Budget cannot be negative.',
            'budget.max' => 'Budget exceeds the maximum allowed amount.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'client',
            'name' => 'project name',
            'description' => 'project description',
            'status' => 'project status',
            'progress' => 'progress',
            'deadline' => 'target deadline',
            'budget' => 'budget',
        ];
    }
}
