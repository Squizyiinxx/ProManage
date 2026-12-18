<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasFactory,HasUuids,LogsActivity, WithActivityLogging;

    protected $table = 'roles';

    protected $primaryKey = 'uuid';

    protected array $logAttributes = ['name'];

    protected string $logName = 'Role';
}
