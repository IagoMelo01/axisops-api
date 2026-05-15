<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Entity;

class Company extends Model
{
    use HasFactory;

    protected $fillable = ['name','tax_id','address','entity_id'];

    // Relação: uma empresa tem muitos usuários
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

     // VEÍCULOS da empresa — método que estava faltando!
     public function vehicles()
     {
         return $this->hasMany(Vehicle::class);
     }
}
