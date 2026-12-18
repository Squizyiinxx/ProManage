<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    use HasFactory,HasUuids,LogsActivity,WithActivityLogging;

    protected $table = 'permissions';

    protected $primaryKey = 'uuid';

    protected array $logAttributes = ['name'];

    protected string $logName = 'Permission';
}
