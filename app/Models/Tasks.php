<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;

class Tasks extends Model
{
    use HasFactory, HasUuids, LogsActivity, SoftDeletes, WithActivityLogging;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'title',
        'description',
        'created_by',
        'project_id',
        'assigned_to',
        'status',
        'priority',
        'due_date',
        'attachments',
    ];

    protected $casts = [
        'attachments' => 'array',
        'due_date' => 'datetime',
    ];

    protected array $logAttributes = [
        'title',
        'description',
        'created_by',
        'project_id',
        'assigned_to',
        'status',
        'priority',
        'due_date',
        'attachments',
    ];

    protected string $logName = 'Task';

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function project()
    {
        return $this->belongsTo(Projects::class, 'project_id');
    }

    public function assigned()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeFilter($query, array $filters): void
    {
        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';

            $query->where(function ($q) use ($search) {
                $q->whereLike('title', $search)
                    ->orWhereLike('status', $search)
                    ->orWhereLike('priority', $search)
                    ->orWhereHas('project', fn ($q) => $q->whereLike('name', $search))
                    ->orWhereHas('creator', fn ($q) => $q->whereLike('name', $search))
                    ->orWhereHas('assigned', fn ($q) => $q->whereLike('name', $search));
            });
        }

        foreach (['status', 'priority', 'assigned_to', 'project_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['trashed']) && $filters['trashed']) {
            $query->onlyTrashed();
        }
        if (! empty($filters['sortBy'])) {
            $sortable = ['title', 'created_at', 'due_date', 'status', 'priority', 'assigned_to'];
            $sortColumn = in_array($filters['sortBy'], $sortable, true) ? $filters['sortBy'] : 'created_at';
            $sortOrder = in_array(strtolower((string) ($filters['sortOrder'] ?? '')), ['asc', 'desc'], true)
                ? strtolower((string) $filters['sortOrder'])
                : 'desc';

            $query->orderBy($sortColumn, $sortOrder);
        } else {
            $query->latest();
        }
    }
}
