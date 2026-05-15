<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA;
use App\Models\Entity;

/**
 * @OA\Schema(
 *     schema="Refuel",
 *     required={"vehicle_id","user_id","refueled_at","litres","total_amount"},
 *     @OA\Property(property="id", type="integer", format="int64", example=1),
 *     @OA\Property(property="vehicle_id", type="integer", format="int64", example=12),
 *     @OA\Property(property="user_id", type="integer", format="int64", example=5),
 *     @OA\Property(property="refueled_at", type="string", format="date", example="2025-06-01"),
 *     @OA\Property(property="litres", type="number", format="float", example=55.5),
 *     @OA\Property(property="station", type="string", example="Posto Central"),
 *     @OA\Property(property="fuel_type", type="string", example="Diesel S10"),
 *     @OA\Property(property="recorded_km", type="integer", example=102345),
 *     @OA\Property(property="total_amount", type="number", format="float", example=400.00),
 *     @OA\Property(property="receipt_photo_path", type="string", example="refuel_receipts/uuid.webp"),
 *     @OA\Property(property="odometer_photo_path", type="string", example="refuel_odometers/uuid.webp"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Refuel extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'vehicle_id',
        'user_id',
        'refueled_at',
        'litres',
        'station',
        'fuel_type',
        'recorded_km',
        'total_amount',
        'receipt_photo_path',
        'odometer_photo_path',
        'entity_id',
    ];

    protected $casts = [
        'refueled_at'  => 'date',
        'litres'       => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
