<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SepomexSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Se llama al comando Artisan para realizar la importacin completa
        $this->command->call('app:import-sepomex', ['--file' => 'CPdescarga.txt']);
    }
}
