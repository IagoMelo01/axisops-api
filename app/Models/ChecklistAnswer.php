<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Entity;

class ChecklistAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'checklist_id',
        'question_id',
        'answer',
        'comment',
        'photo_path',
        'entity_id',
    ];

    public function checklist()
    {
        return $this->belongsTo(Checklist::class);
    }

    public function question()
    {
        return $this->belongsTo(ChecklistQuestion::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }
}
