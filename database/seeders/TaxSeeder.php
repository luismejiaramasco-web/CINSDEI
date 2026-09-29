<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = \App\Models\User::all();
        foreach ($users as $user) {
            \App\Models\Tax::create([
                'user_id' => $user->id,
                'nombre' => 'IVA 16%',
                'clave' => 'IVA-16',
                'tipo' => 'IVA',
                'tasa' => 16.00,
                'exento' => false,
            ]);
            \App\Models\Tax::create([
                'user_id' => $user->id,
                'nombre' => 'IVA Exento',
                'clave' => 'IVA-EXENTO',
                'tipo' => 'IVA',
                'tasa' => 0.00,
                'exento' => true,
            ]);
            \App\Models\Tax::create([
                'user_id' => $user->id,
                'nombre' => 'IVA 0%',
                'clave' => 'IVA-0',
                'tipo' => 'IVA',
                'tasa' => 0.00,
                'exento' => false,
            ]);
        }
    }
}
