<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Contract;
use App\Models\Entity;

class City extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'state',
        'country',
        'entity_id',
    ];

    // Uma cidade pode ter muitos contratos
    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
