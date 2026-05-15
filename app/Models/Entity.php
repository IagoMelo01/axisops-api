<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Entity extends Model
{
    use HasFactory;

    public const SLUG_SUPER_ADMIN = 'super-admin';
    public const SLUG_AXISOPS_DEMO = 'axisops-demo';
    public const SLUG_LOGISTICA_NORTE = 'logistica-norte';
    public const SLUG_LOGISTICA_SUL = 'logistica-sul';

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function companies()
    {
        return $this->hasMany(Company::class);
    }

    public function cities()
    {
        return $this->hasMany(City::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function checklists()
    {
        return $this->hasMany(Checklist::class);
    }

    public function checklistTemplates()
    {
        return $this->hasMany(ChecklistTemplate::class);
    }

    public function checklistQuestions()
    {
        return $this->hasMany(ChecklistQuestion::class);
    }

    public function checklistAnswers()
    {
        return $this->hasMany(ChecklistAnswer::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function vehicleRoutes()
    {
        return $this->hasMany(VehicleRoute::class);
    }

    public function activityTypes()
    {
        return $this->hasMany(ActivityType::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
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
