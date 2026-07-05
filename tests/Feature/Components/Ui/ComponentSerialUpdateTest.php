<?php

namespace Tests\Feature\Components\Ui;

use App\Models\Component;
use App\Models\ComponentSerial;
use App\Models\User;
use Tests\TestCase;

class ComponentSerialUpdateTest extends TestCase
{
    public function test_component_serial_can_be_updated_from_ui(): void
    {
        $user = User::factory()->superuser()->create();
        $component = Component::factory()->create();
        $serial = ComponentSerial::factory()->for($component)->create([
            'serial' => 'SN001',
            'notes' => 'original notes',
            'invoice_number' => 'INV-100',
            'purchase_date' => '2024-01-15',
        ]);

        $this->actingAs($user)
            ->from(route('components.show', $component))
            ->put(route('components.serials.update', [$component, $serial]), [
                'serial' => 'SN002',
                'notes' => 'updated notes',
                'invoice_number' => 'INV-200',
                'purchase_date' => '2024-02-20',
                'purchase_cost' => '83.52',
            ])
            ->assertRedirect(route('components.show', $component).'#serials')
            ->assertSessionHas('success');

        $serial->refresh();

        $this->assertSame('SN002', $serial->serial);
        $this->assertSame('updated notes', $serial->notes);
        $this->assertSame('INV-200', $serial->invoice_number);
        $this->assertSame('2024-02-20', $serial->purchase_date->format('Y-m-d'));
        $this->assertSame(83.52, (float) $serial->purchase_cost);
    }

    public function test_component_serial_delete_redirects_to_serials_tab(): void
    {
        $user = User::factory()->superuser()->create();
        $component = Component::factory()->create();
        $serial = ComponentSerial::factory()->for($component)->create();

        $this->actingAs($user)
            ->from(route('components.show', $component))
            ->delete(route('components.serials.destroy', [$component, $serial]))
            ->assertRedirect(route('components.show', $component).'#serials')
            ->assertSessionHas('success');

        $this->assertSoftDeleted($serial);
    }
}
