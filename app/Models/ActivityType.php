<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityType extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'name',
        'description',
        'requires_vehicle',
        'requires_start_mileage',
        'requires_end_mileage',
        'requires_checklist',
        'checklist_template_id',
        'start_fields',
        'completion_fields',
        'active',
    ];

    protected $casts = [
        'requires_vehicle' => 'boolean',
        'requires_start_mileage' => 'boolean',
        'requires_end_mileage' => 'boolean',
        'requires_checklist' => 'boolean',
        'start_fields' => 'array',
        'completion_fields' => 'array',
        'active' => 'boolean',
    ];

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    public function checklistTemplate()
    {
        return $this->belongsTo(ChecklistTemplate::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
}
