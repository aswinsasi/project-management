<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\CommonQueryScopes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, CommonQueryScopes;

    protected $attributes = [
        'role' => 'user',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed', // Laravel 10+ auto-hashes on set
    ];

    // ── Relationships ──────────────────────────────────────

    /** Projects created by this user (admin) */
    public function projects()
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    /** Tasks assigned to this user */
    public function tasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    /** Comments written by this user */
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // ── Role Helper Methods ────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }
}
