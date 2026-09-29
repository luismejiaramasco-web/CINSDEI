<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\ClientComment;

class ClientCommentFactory extends Factory
{
    protected $model = ClientComment::class;

    public function definition(): array
    {
        return [
            // realText genera frases legibles en español
            'content' => $this->faker->realText(random_int(50, 150)), 
            'created_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'updated_at' => now(),
        ];
    }
}