<?php

namespace Database\Seeders;

use App\Models\ConfiguracionParametro;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ConfiguracionParametroSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $parametros = [
            [
                'clave' => 'valor_hora_contratista',
                'valor' => 3500.00,
                'descripcion' => 'Valor hora de trabajo del contratista para cálculo de costo mensual.',
                'vigente_desde' => now()->toDateString(),
                'vigente_hasta' => null,
                'is_active' => true,
            ],
            [
                'clave' => 'valor_ticket_almuerzo',
                'valor' => 2500.00,
                'descripcion' => 'Valor del ticket de almuerzo diario por trabajador.',
                'vigente_desde' => now()->toDateString(),
                'vigente_hasta' => null,
                'is_active' => true,
            ],
            [
                'clave' => 'valor_colacion',
                'valor' => 1500.00,
                'descripcion' => 'Valor de la colación diaria por trabajador.',
                'vigente_desde' => now()->toDateString(),
                'vigente_hasta' => null,
                'is_active' => true,
            ],
        ];

        foreach ($parametros as $parametro) {
            ConfiguracionParametro::firstOrCreate(['clave' => $parametro['clave']], $parametro);
        }
    }
}
