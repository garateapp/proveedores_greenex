<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Administrador',
                'slug' => 'admin',
                'description' => 'Acceso total al sistema, puede gestionar usuarios, contratistas y configuración.',
                'is_active' => true,
            ],
            [
                'name' => 'Contratista',
                'slug' => 'contratista',
                'description' => 'Gestiona trabajadores de su contratista y consulta reportes.',
                'is_active' => true,
            ],
            [
                'name' => 'Supervisor',
                'slug' => 'supervisor',
                'description' => 'Supervisa trabajadores y consulta asistencia.',
                'is_active' => true,
            ],
            [
                'name' => 'Configurador',
                'slug' => 'configurador',
                'description' => 'Puede parametrizar ítems de gasto y consultar reportes de costo de mano de obra.',
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
