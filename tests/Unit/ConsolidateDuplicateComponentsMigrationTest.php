<?php

namespace Tests\Unit;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Company;
use App\Models\Component;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConsolidateDuplicateComponentsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_consolidates_components_with_the_same_name_and_company(): void
    {
        $company = Company::factory()->create();
        $category = Category::factory()->componentRamCategory()->create();

        $first = Component::factory()->for($company)->for($category)->create([
            'name' => 'Samsung 990 Pro 2TB',
            'serial' => 'SN001',
            'qty' => 1,
        ]);

        $second = Component::factory()->for($company)->for($category)->create([
            'name' => 'Samsung 990 Pro 2TB',
            'serial' => 'SN002',
            'qty' => 1,
        ]);

        $third = Component::factory()->for($company)->for($category)->create([
            'name' => 'Samsung 990 Pro 2TB',
            'serial' => 'SN003',
            'qty' => 1,
        ]);

        $this->runConsolidationMigration();

        $this->assertSame(1, Component::where('name', 'Samsung 990 Pro 2TB')->count());
        $this->assertSame(2, Component::onlyTrashed()->count());

        $canonical = Component::where('name', 'Samsung 990 Pro 2TB')->first();
        $this->assertSame($first->id, $canonical->id);
        $this->assertSame(3, $canonical->qty);
        $this->assertNull($canonical->serial);

        $this->assertEqualsCanonicalizing(
            ['SN001', 'SN002', 'SN003'],
            DB::table('component_serials')
                ->where('component_id', $canonical->id)
                ->whereNull('deleted_at')
                ->pluck('serial')
                ->all()
        );
    }

    public function test_does_not_merge_components_with_the_same_name_in_different_companies(): void
    {
        $category = Category::factory()->componentRamCategory()->create();
        [$companyA, $companyB] = Company::factory()->count(2)->create();

        Component::factory()->for($companyA)->for($category)->create([
            'name' => 'Shared Name',
            'serial' => 'A1',
            'qty' => 1,
        ]);

        Component::factory()->for($companyB)->for($category)->create([
            'name' => 'Shared Name',
            'serial' => 'B1',
            'qty' => 1,
        ]);

        $this->runConsolidationMigration();

        $this->assertSame(2, Component::count());
    }

    public function test_repoints_checkouts_and_links_them_to_serials(): void
    {
        $company = Company::factory()->create();
        $category = Category::factory()->componentRamCategory()->create();
        $asset = Asset::factory()->for($company)->create();

        $checkedOut = Component::factory()->for($company)->for($category)->create([
            'name' => 'Crucial RAM 16GB',
            'serial' => 'RAM001',
            'qty' => 1,
        ]);

        $available = Component::factory()->for($company)->for($category)->create([
            'name' => 'Crucial RAM 16GB',
            'serial' => 'RAM002',
            'qty' => 1,
        ]);

        $checkedOut->assets()->attach($checkedOut->id, [
            'component_id' => $checkedOut->id,
            'asset_id' => $asset->id,
            'assigned_qty' => 1,
            'created_by' => 1,
            'created_at' => now(),
        ]);

        $this->runConsolidationMigration();

        $canonical = Component::where('name', 'Crucial RAM 16GB')->first();

        $this->assertDatabaseHas('components_assets', [
            'component_id' => $canonical->id,
            'asset_id' => $asset->id,
            'assigned_qty' => 1,
        ]);

        $serialId = DB::table('component_serials')
            ->where('component_id', $canonical->id)
            ->where('serial', 'RAM001')
            ->value('id');

        $this->assertDatabaseHas('components_assets', [
            'component_id' => $canonical->id,
            'asset_id' => $asset->id,
            'component_serial_id' => $serialId,
        ]);
    }

    private function runConsolidationMigration(): void
    {
        $migration = include database_path('migrations/2026_07_05_000003_consolidate_duplicate_components_by_name.php');
        $migration->up();
    }
}
