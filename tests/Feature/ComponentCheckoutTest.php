<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Component;
use App\Models\ComponentSerial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComponentCheckoutTest extends TestCase
{
    public function test_can_create_component_with_multiple_serials_and_metadata()
    {
        $admin = User::factory()->superuser()->create();
        $category = Category::factory()->componentRamCategory()->create();

        $this->actingAs($admin)
            ->from(route('components.index'))
            ->post(route('components.store'), [
                'name' => 'Samsung 990 Pro 2TB',
                'qty' => 3,
                'category_id' => $category->id,
                'serials' => [
                    [
                        'serial' => 'test00001',
                        'purchase_date' => '2024-01-15',
                        'invoice_number' => 'INV-1001',
                    ],
                    [
                        'serial' => 'test00002',
                        'purchase_date' => '2024-02-20',
                        'invoice_number' => 'INV-1002',
                    ],
                    [
                        'serial' => 'test00003',
                        'purchase_date' => '2024-03-10',
                        'invoice_number' => 'INV-1003',
                    ],
                ],
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $component = Component::where('name', 'Samsung 990 Pro 2TB')->first();
        $this->assertNotNull($component);
        $this->assertCount(3, $component->serials);

        $this->assertDatabaseHas('component_serials', [
            'component_id' => $component->id,
            'serial' => 'test00001',
            'purchase_date' => '2024-01-15',
            'invoice_number' => 'INV-1001',
        ]);

        $this->assertDatabaseHas('component_serials', [
            'component_id' => $component->id,
            'serial' => 'test00002',
            'purchase_date' => '2024-02-20',
            'invoice_number' => 'INV-1002',
        ]);
    }

    public function test_can_checkout_specific_serial_to_asset()
    {
        $admin = User::factory()->checkoutComponents()->create();
        $asset = Asset::factory()->create();
        $component = Component::factory()->create(['qty' => 2]);
        $serial = ComponentSerial::factory()->for($component)->create(['serial' => 'test00001']);

        $this->actingAs($admin)
            ->from(route('components.index'))
            ->post(route('components.checkout.store', ['componentID' => $component->id]), [
                'asset_id' => $asset->id,
                'component_serial_id' => $serial->id,
                'assigned_qty' => 1,
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('components_assets', [
            'component_id' => $component->id,
            'asset_id' => $asset->id,
            'component_serial_id' => $serial->id,
            'assigned_qty' => 1,
        ]);

        $this->assertTrue($serial->fresh()->isCheckedOut());
        $this->assertEquals(1, $component->fresh()->numRemaining());
    }

    public function test_cannot_checkout_already_checked_out_serial()
    {
        $admin = User::factory()->checkoutComponents()->create();
        $firstAsset = Asset::factory()->create();
        $secondAsset = Asset::factory()->create();
        $component = Component::factory()->create(['qty' => 2]);
        $serial = ComponentSerial::factory()->for($component)->create(['serial' => 'test00001']);

        $this->actingAs($admin)
            ->from(route('components.index'))
            ->post(route('components.checkout.store', ['componentID' => $component->id]), [
                'asset_id' => $firstAsset->id,
                'component_serial_id' => $serial->id,
                'assigned_qty' => 1,
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.index'));

        $this->actingAs($admin)
            ->from(route('components.checkout.show', ['componentID' => $component->id]))
            ->post(route('components.checkout.store', ['componentID' => $component->id]), [
                'asset_id' => $secondAsset->id,
                'component_serial_id' => $serial->id,
                'assigned_qty' => 1,
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.checkout.show', ['componentID' => $component->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('components_assets', 1);
        $this->assertDatabaseHas('components_assets', [
            'component_serial_id' => $serial->id,
            'asset_id' => $firstAsset->id,
        ]);
    }

    public function test_can_checkin_specific_serial()
    {
        $admin = User::factory()->checkoutComponents()->create();
        $asset = Asset::factory()->create();
        $component = Component::factory()->create(['qty' => 1]);
        $serial = ComponentSerial::factory()->for($component)->create(['serial' => 'test00001']);

        $this->actingAs($admin)
            ->from(route('components.index'))
            ->post(route('components.checkout.store', ['componentID' => $component->id]), [
                'asset_id' => $asset->id,
                'component_serial_id' => $serial->id,
                'assigned_qty' => 1,
                'redirect_option' => 'index',
            ]);

        $componentAsset = DB::table('components_assets')->where('component_serial_id', $serial->id)->first();
        $this->assertNotNull($componentAsset);

        $this->actingAs(User::factory()->checkinComponents()->create())
            ->from(route('components.index'))
            ->post(route('components.checkin.store', $componentAsset->id), [
                'checkin_qty' => 1,
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.index'));

        $this->assertDatabaseMissing('components_assets', [
            'component_serial_id' => $serial->id,
        ]);
        $this->assertFalse($serial->fresh()->isCheckedOut());
        $this->assertEquals(1, $component->fresh()->numRemaining());
    }

    public function test_legacy_bulk_checkout_still_works()
    {
        $admin = User::factory()->checkoutComponents()->create();
        $asset = Asset::factory()->create();
        $component = Component::factory()->create(['qty' => 5]);

        $this->actingAs($admin)
            ->from(route('components.index'))
            ->post(route('components.checkout.store', ['componentID' => $component->id]), [
                'asset_id' => $asset->id,
                'assigned_qty' => 2,
                'redirect_option' => 'index',
            ])
            ->assertRedirect(route('components.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('components_assets', [
            'component_id' => $component->id,
            'asset_id' => $asset->id,
            'assigned_qty' => 2,
            'component_serial_id' => null,
        ]);

        $this->assertEquals(3, $component->fresh()->numRemaining());
    }
}
