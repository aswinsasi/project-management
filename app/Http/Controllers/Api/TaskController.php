<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskAssignmentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use ApiResponse;

    public function __construct(
        private TaskAssignmentService $taskAssignmentService
    ) {}

    /**
     * GET /api/projects/{project}/tasks
     */
    public function index(Request $request, Project $project): JsonResponse
    {
        $query = $project->tasks()->with('assignee');

        if ($request->has('status')) {
            $query->filterByStatus($request->status);
        }

        if ($request->has('search')) {
            $query->searchByTitle($request->search);
        }

        $tasks = $query->latest()->paginate(15);

        return $this->success(
            data: TaskResource::collection($tasks),
            message: 'Tasks retrieved successfully.',
            meta: $this->paginationMeta($tasks)
        );
    }

    /**
     * GET /api/tasks/{task}
     */
    public function show(Task $task): JsonResponse
    {
        $task->load(['project', 'assignee', 'comments.user']);

        return $this->success(
            data: new TaskResource($task),
            message: 'Task retrieved successfully.'
        );
    }

    /**
     * POST /api/projects/{project}/tasks
     */
    public function store(StoreTaskRequest $request, Project $project): JsonResponse
    {
        $task = $this->taskAssignmentService->assignTask(
            $project,
            $request->validated()
        );

        return $this->success(
            data: new TaskResource($task->load('assignee')),
            message: 'Task created and assigned successfully.',
            code: 201
        );
    }

    /**
     * PUT /api/tasks/{task}
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $oldAssignee = $task->assigned_to;
        $task->update($request->validated());

        if ($request->has('assigned_to') && $request->assigned_to != $oldAssignee) {
            $this->taskAssignmentService->notifyAssignee($task->fresh());
        }

        return $this->success(
            data: new TaskResource($task->fresh(['project', 'assignee'])),
            message: 'Task updated successfully.'
        );
    }

    /**
     * DELETE /api/tasks/{task}
     */
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return $this->success(
            message: 'Task deleted successfully.'
        );
    }
}
