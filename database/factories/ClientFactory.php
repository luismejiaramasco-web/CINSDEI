<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    public function definition(): array
    {
        $esFisica = $this->faker->boolean();
        
        // Generamos RFC válido (4 letras + 6 números + 3 homoclave)
        $letras = $esFisica ? $this->faker->regexify('[A-Z]{4}') : $this->faker->regexify('[A-Z]{3}');
        $fecha = $this->faker->numerify('######');
        $homoclave = $this->faker->regexify('[A-Z0-9]{3}');
        $rfc = $letras . $fecha . $homoclave;

        return [
            'tipo_persona' => $esFisica ? 'fisica' : 'moral',
            'rfc' => $rfc,
            
            // Nombres de empresas o personas en español
            'razon_social' => $esFisica ? $this->faker->name() : $this->faker->company() . ' S.A. de C.V.',
            
            'regimen_fiscal' => $esFisica 
                ? '612 - Personas Físicas con Actividades Empresariales' 
                : '601 - General de Ley Personas Morales',
            
            // AQUÍ ESTÁ LA SOLUCIÓN DEL ERROR:
            // Forzamos exactamente 5 números. Faker->postcode() a veces falla.
            'cp' => $this->faker->numerify('#####'), 
            
            // Direcciones mexicanas
            'calle' => $this->faker->streetName(),
            'numero_ext' => $this->faker->buildingNumber(),
            'colonia' => 'Col. ' . $this->faker->citySuffix(), 
            'municipio' => $this->faker->city(),
            'estado' => $this->faker->state(), 
            
            'contactos' => json_encode([
                [
                    'nombre' => $this->faker->firstName() . ' ' . $this->faker->lastName(),
                    'puesto' => $this->faker->jobTitle(),
                    'email' => $this->faker->email(),
                    'telefono' => $this->faker->phoneNumber(),
                    'whatsapp' => $this->faker->phoneNumber(),
                ]
            ]),
        ];
    }
}