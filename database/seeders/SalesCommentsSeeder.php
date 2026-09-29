<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Client;
use App\Models\User;
use App\Models\ClientComment;

class SalesCommentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $client = Client::first();
        $user = User::first();

        if (!$client || !$user) {
            $this->command->error('No se encontr un cliente o un usuario para asociar los comentarios.');
            return;
        }

        $phrases = [
            'Solicitó cotización para pedido especial de químicos.',
            'Seguimiento a la entrega programada para el lunes.',
            'Interés en el nuevo catálogo de productos de limpieza.',
            'Llamada de cortesía, comenta que está satisfecho con el servicio.',
            'Reporta retraso en la última factura, pendiente revisión.',
            'Pregunta por descuentos por volumen en compras mayores.',
            'Solicita ficha técnica de los nuevos solventes.',
            'Se coordinó visita técnica para demostración de máquinas.',
            'Envió comprobante de pago por transferencia.',
            'Confirmó recepción de muestras enviadas el martes.',
            'Pide ajuste en los tiempos de entrega por alta demanda.',
            'Referido por otro cliente del sector industrial.',
            'Consulta existencias de alcohol isopropílico.',
            'Reunión presencial para negociar contrato anual.',
            'Envió correo con lista de insumos necesarios para el trimestre.',
            'Reportó un envase dañado en el último envío, se enviará reposición.',
            'Agradeció el soporte técnico brindado telefónicamente.',
            'Solicita cambio de dirección fiscal para futuras facturas.',
            'Pide extensión de crédito a 45 días.',
            'Interesado en capacitación sobre manejo de residuos químicos.'
        ];

        $this->command->info('Generando 200 comentarios de ventas para el cliente: ' . $client->name);

        for ($i = 0; $i < 200; $i++) {
            ClientComment::create([
                'client_id' => $client->id,
                'user_id' => $user->id,
                'content' => $phrases[array_rand($phrases)] . ' (Comentario #' . ($i + 1) . ')',
                'created_at' => now()->subDays(rand(0, 365))->subHours(rand(0, 24))
            ]);
        }

        $this->command->info('¡Listo! 200 comentarios creados exitosamente.');
    }
}
