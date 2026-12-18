<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;

class Projects extends Model
{
    use HasFactory, HasUuids, LogsActivity,SoftDeletes, WithActivityLogging;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name', 'description', 'client_id', 'manager_id',
        'status', 'started_at', 'deadline', 'is_active', 'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
        'started_at' => 'datetime',
        'deadline' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected array $logAttributes = ['name', 'description', 'client_id', 'manager_id', 'status', 'started_at', 'deadline', 'is_active', 'attachments'];

    protected string $logName = 'Project';

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function tasks()
    {
        return $this->hasMany(Tasks::class, 'project_id');
    }
}
