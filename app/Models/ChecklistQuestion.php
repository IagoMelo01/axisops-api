<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Entity;

class ChecklistQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'checklist_template_id',
        'text',
        'order',
        'require_photo_ok',
        'require_photo_not_ok',
        'entity_id',
    ];

    public function template()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function answers()
    {
        return $this->hasMany(ChecklistAnswer::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
