<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA;
use App\Models\Entity;

/**
 * @OA\Schema(
 *     schema="Expense",
 *     required={"vehicle_id","user_id","type","amount","expense_date"},
 *     @OA\Property(property="id", type="integer", format="int64", example=1),
 *     @OA\Property(property="vehicle_id", type="integer", format="int64", example=12),
 *     @OA\Property(property="user_id", type="integer", format="int64", example=5),
 *     @OA\Property(property="type", type="string", example="maintenance"),
 *     @OA\Property(property="amount", type="number", format="float", example=299.90),
 *     @OA\Property(property="expense_date", type="string", format="date", example="2025-06-01"),
 *     @OA\Property(property="description", type="string", example="Troca de pastilhas de freio"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'vehicle_id',
        'user_id',
        'type',
        'amount',
        'expense_date',
        'description',
        'entity_id',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'decimal:2',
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
