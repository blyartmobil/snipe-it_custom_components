<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Company;
use App\Models\Component;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComponentSerialMetadataMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_component_serial_import_carries_financial_metadata(): void
    {
        $company = Company::factory()->create();
        $category = Category::factory()->componentRamCategory()->create();

        $component = Component::factory()->for($company)->for($category)->create([
            'serial' => 'LEGACY-SN-1',
            'purchase_date' => '2024-03-15',
            'purchase_cost' => 129.9900,
            'order_number' => 987654,
            'qty' => 1,
        ]);

        $this->runLegacySerialImportMigration();

        $this->assertDatabaseHas('component_serials', [
            'component_id' => $component->id,
            'serial' => 'LEGACY-SN-1',
            'purchase_date' => '2024-03-15',
            'purchase_cost' => 129.9900,
            'invoice_number' => '987654',
        ]);
    }

    public function test_backfill_migration_populates_missing_serial_metadata_from_parent_component(): void
    {
        $company = Company::factory()->create();
        $category = Category::factory()->componentRamCategory()->create();

        $component = Component::factory()->for($company)->for($category)->create([
            'purchase_date' => '2025-01-10',
            'purchase_cost' => 45.5000,
            'order_number' => 12345,
            'qty' => 2,
        ]);

        DB::table('component_serials')->insert([
            'component_id' => $component->id,
            'serial' => 'UNIT-A',
            'purchase_date' => null,
            'purchase_cost' => null,
            'invoice_number' => null,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->runBackfillMigration();

        $this->assertDatabaseHas('component_serials', [
            'component_id' => $component->id,
            'serial' => 'UNIT-A',
            'purchase_date' => '2025-01-10',
            'purchase_cost' => 45.5000,
            'invoice_number' => '12345',
        ]);
    }

    public function test_consolidation_carries_financial_metadata_from_duplicate_component_rows(): void
    {
        $company = Company::factory()->create();
        $category = Category::factory()->componentRamCategory()->create();

        Component::factory()->for($company)->for($category)->create([
            'name' => 'NVMe Drive 1TB',
            'serial' => 'SN-A',
            'purchase_date' => '2023-06-01',
            'purchase_cost' => 99.9900,
            'order_number' => 111,
            'qty' => 1,
        ]);

        Component::factory()->for($company)->for($category)->create([
            'name' => 'NVMe Drive 1TB',
            'serial' => 'SN-B',
            'purchase_date' => '2023-07-01',
            'purchase_cost' => 109.9900,
            'order_number' => 222,
            'qty' => 1,
        ]);

        $this->runConsolidationMigration();

        $this->assertDatabaseHas('component_serials', [
            'serial' => 'SN-A',
            'purchase_date' => '2023-06-01',
            'purchase_cost' => 99.9900,
            'invoice_number' => '111',
        ]);

        $this->assertDatabaseHas('component_serials', [
            'serial' => 'SN-B',
            'purchase_date' => '2023-07-01',
            'purchase_cost' => 109.9900,
            'invoice_number' => '222',
        ]);
    }

    private function runLegacySerialImportMigration(): void
    {
        $migration = include database_path('migrations/2026_07_03_000002_add_component_serial_id_to_components_assets_table.php');
        $migration->up();
    }

    private function runBackfillMigration(): void
    {
        $migration = include database_path('migrations/2026_07_05_000004_add_purchase_metadata_to_component_serials_table.php');
        $migration->up();
    }

    private function runConsolidationMigration(): void
    {
        $migration = include database_path('migrations/2026_07_05_000003_consolidate_duplicate_components_by_name.php');
        $migration->up();
    }
}
