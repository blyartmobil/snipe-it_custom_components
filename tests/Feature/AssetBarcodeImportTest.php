<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Setting;
use App\Models\Statuslabel;
use App\Models\User;
use Tests\TestCase;

class AssetBarcodeImportTest extends TestCase
{
    public function test_reusable_bulk_barcode_import_creates_multiple_assets(): void
    {
        $this->settings->enableAutoIncrement();

        $user = User::factory()->superuser()->create();
        $model = AssetModel::factory()->create();
        $status = Statuslabel::factory()->create();

        $this->actingAs($user)
            ->from(route('hardware.bulk-barcode.show'))
            ->post(route('hardware.bulk-barcode-save'), [
                'model_id' => $model->id,
                'status_id' => $status->id,
                'scanned_items' => [
                    ['barcode' => 'SERIAL-001'],
                    ['barcode' => 'SERIAL-002'],
                ],
            ])
            ->assertRedirect(route('hardware.index'))
            ->assertSessionHas('success');

        $assets = Asset::query()
            ->whereIn('serial', ['SERIAL-001', 'SERIAL-002'])
            ->orderBy('serial')
            ->get();

        $this->assertCount(2, $assets);
        $this->assertSame($model->id, $assets[0]->model_id);
        $this->assertSame($status->id, $assets[0]->status_id);
        $this->assertNotSame($assets[0]->asset_tag, $assets[1]->asset_tag);
        $this->assertNotEmpty($assets[0]->asset_tag);
        $this->assertNotEmpty($assets[1]->asset_tag);
    }

    public function test_asset_import_rolls_back_on_duplicate_serial(): void
    {
        $this->settings->enableAutoIncrement();

        $user = User::factory()->superuser()->create();
        $model = AssetModel::factory()->create();
        $status = Statuslabel::factory()->create();

        Asset::factory()->create([
            'model_id' => $model->id,
            'status_id' => $status->id,
            'serial' => 'SERIAL-EXISTING',
        ]);

        $this->actingAs($user)
            ->from(route('hardware.bulk-barcode.show'))
            ->post(route('hardware.bulk-barcode-save'), [
                'model_id' => $model->id,
                'status_id' => $status->id,
                'scanned_items' => [
                    ['barcode' => 'SERIAL-EXISTING'],
                    ['barcode' => 'SERIAL-NEW'],
                ],
            ])
            ->assertRedirect(route('hardware.bulk-barcode.show'))
            ->assertSessionHasErrors('scanned_items.0.barcode');

        $this->assertNull(Asset::where('serial', 'SERIAL-NEW')->first());
    }

    public function test_asset_import_rejects_duplicate_serials_in_batch(): void
    {
        $this->settings->enableAutoIncrement();

        $user = User::factory()->superuser()->create();
        $model = AssetModel::factory()->create();
        $status = Statuslabel::factory()->create();

        $this->actingAs($user)
            ->from(route('hardware.bulk-barcode.show'))
            ->post(route('hardware.bulk-barcode-save'), [
                'model_id' => $model->id,
                'status_id' => $status->id,
                'scanned_items' => [
                    ['barcode' => 'SERIAL-DUP'],
                    ['barcode' => 'SERIAL-DUP'],
                ],
            ])
            ->assertRedirect(route('hardware.bulk-barcode.show'))
            ->assertSessionHasErrors('scanned_items');

        $this->assertSame(0, Asset::where('serial', 'SERIAL-DUP')->count());
    }

    public function test_bulk_barcode_page_renders_for_authorized_users(): void
    {
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('hardware.bulk-barcode.show'))
            ->assertOk()
            ->assertSee(trans('admin/hardware/general.bulk_barcode_import'))
            ->assertSee('barcode-bulk-ingest-form', false);
    }
}
