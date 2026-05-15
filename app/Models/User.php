<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Entity;
use App\Models\Expense;
use App\Models\Refuel;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'entity_id',
        'company_id',
        'role',
    ];

    // company_id não deve ser exposto diretamente
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // casting
    protected $casts = [
        'email_verified_at' => 'datetime',
        'role' => UserRole::class,
    ];

    // Relação: usuário pertence a uma empresa
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

    // Helpers de papel
    // O método isAdmin
    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isDriver(): bool
    {
        return $this->role === UserRole::DRIVER;
    }

    public function isMechanic(): bool
    {
        return $this->role === UserRole::MECHANIC;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->entity?->slug === Entity::SLUG_SUPER_ADMIN;
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function checklists()
    {
        return $this->hasMany(Checklist::class);
    }

    public function routes()
    {
        return $this->hasMany(VehicleRoute::class);
    }

    public function assignedActivities()
    {
        return $this->hasMany(Activity::class, 'assigned_user_id');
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
