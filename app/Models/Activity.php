<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'client_uuid',
        'entity_id',
        'activity_type_id',
        'title',
        'description',
        'status',
        'priority',
        'assigned_user_id',
        'vehicle_id',
        'contract_id',
        'checklist_id',
        'start_at',
        'completed_at',
        'due_at',
        'location_start',
        'location_end',
        'mileage_start',
        'mileage_end',
        'custom_data',
        'completion_data',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'completed_at' => 'datetime',
        'due_at' => 'datetime',
        'custom_data' => 'array',
        'completion_data' => 'array',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function priorities(): array
    {
        return [
            self::PRIORITY_LOW,
            self::PRIORITY_NORMAL,
            self::PRIORITY_HIGH,
        ];
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function type()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    public function checklist()
    {
        return $this->belongsTo(Checklist::class);
    }
}
