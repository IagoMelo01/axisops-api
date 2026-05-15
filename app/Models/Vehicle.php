<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Checklist;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Entity;
use App\Models\Expense;
use App\Models\Refuel;
use App\Models\VehicleRoute;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'entity_id',
        'contract_id',
        'plate',
        'make',
        'model',
        'year',
        'mileage',
        'fuel_type',
        'tank_capacity',
        'checklist_template_id'
    ];

    protected $casts = [
        'tank_capacity' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function checklists()
    {
        return $this->hasMany(Checklist::class);
    }

    public function routes()
    {
        return $this->hasMany(VehicleRoute::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function checklistTemplate()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function refuels()
    {
        return $this->hasMany(Refuel::class);
    }
}
