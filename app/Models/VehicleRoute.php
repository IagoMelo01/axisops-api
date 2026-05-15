<?php

namespace App\Models;

use App\Models\Contract;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleRoute extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'vehicle_id','contract_id','user_id',
        'entity_id',
        'start_date','end_date',
        'origin','destination',
        'mileage_start','mileage_end',
        'opening_additional_data','closing_additional_data'
    ];

    protected $casts = [
        'opening_additional_data' => 'array',
        'closing_additional_data' => 'array',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
