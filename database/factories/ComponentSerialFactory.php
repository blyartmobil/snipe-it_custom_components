<?php

namespace Database\Factories;

use App\Models\Component;
use App\Models\ComponentSerial;
use Illuminate\Database\Eloquent\Factories\Factory;

class ComponentSerialFactory extends Factory
{
    protected $model = ComponentSerial::class;

    public function definition(): array
    {
        return [
            'component_id' => Component::factory(),
            'serial' => $this->faker->unique()->uuid(),
            'purchase_date' => $this->faker->date(),
            'invoice_number' => $this->faker->bothify('INV-####'),
            'notes' => null,
        ];
    }
}
