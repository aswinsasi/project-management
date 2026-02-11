<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CommonQueryScopes;

class Task extends Model
{
    use HasFactory, CommonQueryScopes;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $fillable = [
        'title',
        'description',
        'status',
        'due_date',
        'project_id',
        'assigned_to',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    // ── Relationships ──────────────────────────────────────

    /** The project this task belongs to */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /** The user this task is assigned to */
    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Comments on this task */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}
