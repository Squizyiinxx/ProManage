<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, HasUuids, LogsActivity,Notifiable, SoftDeletes,WithActivityLogging;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
        'is_active' => 'boolean',
    ];

    protected array $logAttributes = [
        'name',
        'email',
        'is_active',
        'preferences',
    ];

    protected string $logName = 'User';

    public function projects()
    {
        return $this->hasMany(Projects::class, 'manager_id');
    }

    public function tasks()
    {
        return $this->hasMany(Tasks::class, 'assigned_to');
    }
}
