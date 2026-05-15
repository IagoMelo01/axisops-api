<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Entity;

class ChecklistTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'created_by',
        'entity_id',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions()
    {
        return $this->hasMany(ChecklistQuestion::class);
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'checklist_template_id');
    }

    public function activityTypes()
    {
        return $this->hasMany(ActivityType::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
