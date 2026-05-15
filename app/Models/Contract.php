<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\City;       // no Contract
use App\Models\Company;
use App\Models\Entity;
use App\Models\Vehicle;    // no Contract
use App\Models\VehicleRoute;


class Contract extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'city_id',
        'contractor_id',
        'contracted_id',
        'route_additional_fields',
        'entity_id',
    ];

    protected $casts = [
        'route_additional_fields' => 'array',
    ];

    // Quem contrata
    public function contractor()
    {
        return $this->belongsTo(Company::class, 'contractor_id');
    }

    // Quem é contratado
    public function contracted()
    {
        return $this->belongsTo(Company::class, 'contracted_id');
    }

    // Em qual cidade
    public function city()
    {
        return $this->belongsTo(City::class);
    }

    // Veículos atrelados a este contrato
    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'contract_id');
    }

    public function routes()
    {
        return $this->hasMany(VehicleRoute::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
