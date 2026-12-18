<?php

namespace App\Models;

use App\Traits\WithActivityLogging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;

class Client extends Model
{
    use HasFactory, HasUuids, LogsActivity, SoftDeletes, WithActivityLogging;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = ['is_active' => 'boolean'];

    protected $fillable = ['name', 'email', 'phone', 'company', 'address', 'is_active'];

    protected array $logAttributes = [
        'name', 'email', 'phone', 'company', 'address', 'is_active',
    ];

    protected string $logName = 'Client';

    public function projects()
    {
        return $this->hasMany(Projects::class);
    }
}
