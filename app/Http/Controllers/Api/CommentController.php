<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    /**
     * GET /api/tasks/{task}/comments
     *
     * Lists all comments for a task with user info.
     */
    public function index(Task $task): JsonResponse
    {
        $comments = $task->comments()
            ->with('user')
            ->latest()
            ->paginate(15);

        return response()->json([
            'data' => CommentResource::collection($comments),
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page'    => $comments->lastPage(),
                'total'        => $comments->total(),
            ],
        ]);
    }

    /**
     * POST /api/tasks/{task}/comments
     *
     * Any authenticated user can add a comment to a task.
     */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $comment = $task->comments()->create([
            'body'    => $request->validated('body'),
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Comment added successfully.',
            'data'    => new CommentResource($comment->load('user')),
        ], 201);
    }
}
