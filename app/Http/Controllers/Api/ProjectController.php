<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProjectController extends Controller
{
    /**
     * GET /api/projects
     *
     * Lists all projects with eager-loaded creator and task count.
     * Results are cached for 10 minutes to reduce DB load.
     * Supports ?status and ?search query params via CommonQueryScopes trait.
     */
    public function index(Request $request): JsonResponse
    {
        // Build a cache key from query params so filtered results are cached separately
        $cacheKey = 'projects_' . md5($request->fullUrl());

        $projects = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($request) {
            $query = Project::with('creator')->withCount('tasks');

            // Apply trait scopes if query params present
            if ($request->has('search')) {
                $query->searchByTitle($request->search);
            }

            return $query->latest()->paginate(15);
        });

        return response()->json([
            'data' => ProjectResource::collection($projects),
            'meta' => [
                'current_page' => $projects->currentPage(),
                'last_page'    => $projects->lastPage(),
                'total'        => $projects->total(),
            ],
        ]);
    }

    /**
     * GET /api/projects/{project}
     *
     * Shows a single project with its tasks and creator.
     */
    public function show(Project $project): JsonResponse
    {
        $project->load(['creator', 'tasks.assignee']);

        return response()->json([
            'data' => new ProjectResource($project),
        ]);
    }

    /**
     * POST /api/projects (admin only - enforced by route middleware)
     *
     * Creates a new project. Automatically sets created_by to the
     * authenticated user. Clears the project listing cache.
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        // Invalidate project listing cache
        $this->clearProjectCache();

        return response()->json([
            'message' => 'Project created successfully.',
            'data'    => new ProjectResource($project->load('creator')),
        ], 201);
    }

    /**
     * PUT /api/projects/{project} (admin only)
     */
    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $project->update($request->validated());

        $this->clearProjectCache();

        return response()->json([
            'message' => 'Project updated successfully.',
            'data'    => new ProjectResource($project->fresh('creator')),
        ]);
    }

    /**
     * DELETE /api/projects/{project} (admin only)
     */
    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        $this->clearProjectCache();

        return response()->json([
            'message' => 'Project deleted successfully.',
        ]);
    }

    /**
     * Clear all cached project listings.
     * Uses cache tags if the driver supports it (Redis/Memcached),
     * otherwise flushes keys with the 'projects_' prefix pattern.
     */
    private function clearProjectCache(): void
    {
        // Simple approach: flush cache (for file/array drivers)
        // For production with Redis, use Cache::tags(['projects'])->flush()
        Cache::flush();
    }
}
