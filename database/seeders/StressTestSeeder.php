<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientComment; // <--- CAMBIO: Usamos el nombre real de tu archivo
use App\Models\User;
use Illuminate\Database\Seeder;

class StressTestSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Asegurarnos de tener un usuario
        $user = User::first();
        
        if (!$user) {
            $user = User::factory()->create([
                'name' => 'Admin Test',
                'email' => 'admin@test.com',
                'password' => bcrypt('password'),
            ]);
        }

        $this->command->info("Usando usuario ID: {$user->id} ({$user->email})");
        $this->command->info('Generando clientes masivos...');

        // 2. Crear 20 Clientes
        $clients = Client::factory(20)->create([
            'user_id' => $user->id 
        ]);

        // 3. Generar comentarios (ClientComment)
        foreach ($clients as $client) {
            
            // Notas históricas
            $cantidadNotas = random_int(40, 80);

            // CAMBIO: Usamos ClientComment::factory()
            ClientComment::factory($cantidadNotas)->create([
                'client_id' => $client->id,
                'user_id' => $user->id, 
            ]);
            
            // Notas recientes para el calendario actual
            ClientComment::factory(5)->create([
                'client_id' => $client->id,
                'user_id' => $user->id,
                'created_at' => now()->subDays(random_int(0, 5)), 
            ]);
        }

        $this->command->info('¡Prueba generada con éxito usando ClientComment!');
    }
}