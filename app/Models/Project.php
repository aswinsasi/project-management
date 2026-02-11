<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CommonQueryScopes;

class Project extends Model
{
    use HasFactory, CommonQueryScopes;

    protected $fillable = [
        'title',
        'description',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // ── Relationships ──────────────────────────────────────

    /** The admin user who created this project */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** All tasks under this project */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }
}
