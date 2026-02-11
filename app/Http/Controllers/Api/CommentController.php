<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Task;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/tasks/{task}/comments
     */
    public function index(Task $task): JsonResponse
    {
        $comments = $task->comments()
            ->with('user')
            ->latest()
            ->paginate(15);

        return $this->success(
            data: CommentResource::collection($comments),
            message: 'Comments retrieved successfully.',
            meta: $this->paginationMeta($comments)
        );
    }

    /**
     * POST /api/tasks/{task}/comments
     */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $comment = $task->comments()->create([
            'body'    => $request->validated('body'),
            'user_id' => $request->user()->id,
        ]);

        return $this->success(
            data: new CommentResource($comment->load('user')),
            message: 'Comment added successfully.',
            code: 201
        );
    }
}
