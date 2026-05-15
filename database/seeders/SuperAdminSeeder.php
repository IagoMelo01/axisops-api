<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $entity = Entity::where('slug', Entity::SLUG_SUPER_ADMIN)->first();

        if (! $entity) {
            $this->command?->warn('Entidade de super admin não encontrada. Execute o EntitySeeder primeiro.');
            return;
        }

        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@axisops.local'],
            [
                'name' => 'Administrador Global AxisOps',
                'password' => Hash::make('Secret123'),
                'role' => UserRole::ADMIN->value,
                'entity_id' => $entity->id,
                'company_id' => null,
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info(sprintf('Super admin %s preparado com acesso global.', $superAdmin->email));
    }
}
