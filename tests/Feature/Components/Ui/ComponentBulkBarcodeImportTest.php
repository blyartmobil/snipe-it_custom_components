<?php

namespace Tests\Feature\Components\Ui;

use App\Models\Category;
use App\Models\Component;
use App\Models\ComponentSerial;
use App\Models\User;
use Tests\TestCase;

class ComponentBulkBarcodeImportTest extends TestCase
{
    public function test_bulk_barcode_import_creates_component_serials(): void
    {
        $user = User::factory()->superuser()->create();
        $category = Category::factory()->componentRamCategory()->create();
        $component = Component::factory()->create([
            'category_id' => $category->id,
            'qty' => 1,
        ]);

        $this->actingAs($user)
            ->from(route('components.bulk-barcode.show', $component))
            ->post(route('components.bulk-barcode-save', $component), [
                'scanned_items' => [
                    [
                        'barcode' => 'SN-1001',
                        'purchase_date' => '2024-01-15',
                        'purchase_cost' => '55.99',
                        'invoice_number' => 'INV-1001',
                    ],
                    [
                        'barcode' => 'SN-1002',
                        'purchase_date' => '2024-02-20',
                        'purchase_cost' => '55.99',
                        'invoice_number' => 'INV-1002',
                    ],
                ],
            ])
            ->assertRedirect(route('components.show', $component).'#serials')
            ->assertSessionHas('success');

        $this->assertSame(2, $component->serials()->count());
        $this->assertSame(2, $component->fresh()->qty);

        $firstSerial = $component->serials()->where('serial', 'SN-1001')->first();
        $this->assertNotNull($firstSerial);
        $this->assertSame('INV-1001', $firstSerial->invoice_number);
        $this->assertSame('2024-01-15', $firstSerial->purchase_date->format('Y-m-d'));
        $this->assertSame(55.99, (float) $firstSerial->purchase_cost);
    }

    public function test_bulk_barcode_import_rejects_existing_serial(): void
    {
        $user = User::factory()->superuser()->create();
        $category = Category::factory()->componentRamCategory()->create();
        $component = Component::factory()->create([
            'category_id' => $category->id,
            'qty' => 2,
        ]);

        ComponentSerial::factory()->for($component)->create(['serial' => 'SN-EXISTING']);

        $this->actingAs($user)
            ->from(route('components.bulk-barcode.show', $component))
            ->post(route('components.bulk-barcode-save', $component), [
                'scanned_items' => [
                    [
                        'barcode' => 'SN-EXISTING',
                        'purchase_date' => '2024-01-15',
                    ],
                    [
                        'barcode' => 'SN-NEW',
                        'purchase_date' => '2024-02-20',
                    ],
                ],
            ])
            ->assertRedirect(route('components.bulk-barcode.show', $component))
            ->assertSessionHasErrors('scanned_items.0.barcode');

        $this->assertSame(1, $component->serials()->count());
        $this->assertNull($component->serials()->where('serial', 'SN-NEW')->first());
    }

    public function test_bulk_barcode_import_rejects_duplicate_barcodes_in_batch(): void
    {
        $user = User::factory()->superuser()->create();
        $category = Category::factory()->componentRamCategory()->create();
        $component = Component::factory()->create([
            'category_id' => $category->id,
            'qty' => 1,
        ]);

        $this->actingAs($user)
            ->from(route('components.bulk-barcode.show', $component))
            ->post(route('components.bulk-barcode-save', $component), [
                'scanned_items' => [
                    ['barcode' => 'SN-DUP'],
                    ['barcode' => 'SN-DUP'],
                ],
            ])
            ->assertRedirect(route('components.bulk-barcode.show', $component))
            ->assertSessionHasErrors('scanned_items');

        $this->assertSame(0, $component->serials()->count());
    }

    public function test_bulk_barcode_page_renders_for_authorized_users(): void
    {
        $user = User::factory()->superuser()->create();
        $component = Component::factory()->create();

        $this->actingAs($user)
            ->get(route('components.bulk-barcode.show', $component))
            ->assertOk()
            ->assertSee(trans('admin/components/general.bulk_barcode_import'))
            ->assertSee('barcode-bulk-ingest-form', false);
    }
}
