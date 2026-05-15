<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Entity;

class Checklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'vehicle_id',
        'entity_id',
        'user_id',
        'date',
        'status',
        'observations',
        'vehicle_mileage',
        'odometer_photo_path',
        'checklist_template_id'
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

    public function template()
    {
        return $this->belongsTo(ChecklistTemplate::class, 'checklist_template_id');
    }

    public function recalculateStatus(): void
    {
        $answers = $this->answers()->pluck('answer')->all();

        if (in_array('DAMAGED', $answers, true)) {
            $new = 'DAMAGED';
        } elseif (in_array('NOT_OK', $answers, true)) {
            $new = 'NOT_OK';
        } else {
            $new = 'OK';
        }

        // Só atualiza se mudou
        if ($this->status !== $new) {
            $this->update(['status' => $new]);
        }
    }

    // relação answers
    public function answers()
    {
        return $this->hasMany(ChecklistAnswer::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }
}
