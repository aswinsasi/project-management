<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProjectController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/projects
     */
    public function index(Request $request): JsonResponse
    {
        $cacheKey = 'projects_' . md5($request->fullUrl());

        $projects = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($request) {
            $query = Project::with('creator')->withCount('tasks');

            if ($request->has('search')) {
                $query->searchByTitle($request->search);
            }

            return $query->latest()->paginate(15);
        });

        return $this->success(
            data: ProjectResource::collection($projects),
            message: 'Projects retrieved successfully.',
            meta: $this->paginationMeta($projects)
        );
    }

    /**
     * GET /api/projects/{project}
     */
    public function show(Project $project): JsonResponse
    {
        $project->load(['creator', 'tasks.assignee']);

        return $this->success(
            data: new ProjectResource($project),
            message: 'Project retrieved successfully.'
        );
    }

    /**
     * POST /api/projects
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $this->clearProjectCache();

        return $this->success(
            data: new ProjectResource($project->load('creator')),
            message: 'Project created successfully.',
            code: 201
        );
    }

    /**
     * PUT /api/projects/{project}
     */
    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $project->update($request->validated());

        $this->clearProjectCache();

        return $this->success(
            data: new ProjectResource($project->fresh('creator')),
            message: 'Project updated successfully.'
        );
    }

    /**
     * DELETE /api/projects/{project}
     */
    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        $this->clearProjectCache();

        return $this->success(
            message: 'Project deleted successfully.'
        );
    }

    private function clearProjectCache(): void
    {
        Cache::flush();
    }
}
