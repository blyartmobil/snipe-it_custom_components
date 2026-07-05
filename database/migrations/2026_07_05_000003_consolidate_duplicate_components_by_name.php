<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidate legacy component rows that share the same name (within a company)
 * into a single component with multiple component_serials records.
 *
 * Typical legacy pattern: one DB row per physical unit, each with qty=1 and a
 * unique components.serial value. This migration merges those rows so the new
 * serialized-components schema can track each unit under one parent component.
 */
return new class extends Migration
{
    private const COMPONENT_CLASS = 'App\\Models\\Component';

    public function up(): void
    {
        if (! Schema::hasTable('component_serials')) {
            return;
        }

        $components = DB::table('components')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'name', 'company_id', 'qty', 'serial']);

        $groups = $components->groupBy(fn ($row) => $this->groupKey($row->name, $row->company_id));

        foreach ($groups as $group) {
            if ($group->count() < 2) {
                continue;
            }

            $this->consolidateGroup($group);
        }
    }

    public function down(): void
    {
        // Non-reversible: merged component rows cannot be split automatically.
    }

    private function groupKey(?string $name, ?int $companyId): string
    {
        $normalizedName = mb_strtolower(trim((string) $name));

        return $normalizedName.'|'.($companyId ?? 'null');
    }

    private function consolidateGroup(Collection $group): void
    {
        /** @var object $canonical */
        $canonical = $group->first();
        $duplicates = $group->slice(1);
        $totalQty = (int) $group->sum('qty');

        $canonicalSerial = trim((string) $canonical->serial);

        if ($canonicalSerial !== '') {
            $serialId = $this->findOrCreateSerial($canonical->id, $canonicalSerial);
            $this->linkCheckoutToSerial($canonical->id, $serialId);
        }

        foreach ($duplicates as $duplicate) {
            $this->migrateDuplicateIntoCanonical($duplicate, $canonical->id);
        }

        $serialCount = DB::table('component_serials')
            ->where('component_id', $canonical->id)
            ->whereNull('deleted_at')
            ->count();

        DB::table('components')
            ->where('id', $canonical->id)
            ->update([
                'qty' => max($totalQty, $serialCount, 1),
                'serial' => null,
                'updated_at' => now(),
            ]);
    }

    private function migrateDuplicateIntoCanonical(object $duplicate, int $canonicalId): void
    {
        $legacySerialId = null;
        $legacySerial = trim((string) $duplicate->serial);

        if ($legacySerial !== '') {
            $legacySerialId = $this->findOrCreateSerial($canonicalId, $legacySerial);
        }

        $serialIds = DB::table('component_serials')
            ->where('component_id', $duplicate->id)
            ->whereNull('deleted_at')
            ->pluck('id');

        foreach ($serialIds as $serialId) {
            $this->reassignSerial((int) $serialId, $canonicalId);
        }

        DB::table('components_assets')
            ->where('component_id', $duplicate->id)
            ->update(['component_id' => $canonicalId]);

        if ($legacySerialId) {
            $this->linkCheckoutToSerial($canonicalId, $legacySerialId);
        }

        DB::table('action_logs')
            ->where('item_type', self::COMPONENT_CLASS)
            ->where('item_id', $duplicate->id)
            ->update(['item_id' => $canonicalId]);

        DB::table('components')
            ->where('id', $duplicate->id)
            ->update([
                'deleted_at' => Carbon::now(),
                'serial' => null,
                'updated_at' => now(),
            ]);
    }

    private function reassignSerial(int $serialId, int $canonicalId): void
    {
        $serial = DB::table('component_serials')->where('id', $serialId)->first();

        if (! $serial) {
            return;
        }

        $existingOnCanonical = DB::table('component_serials')
            ->where('component_id', $canonicalId)
            ->where('serial', $serial->serial)
            ->whereNull('deleted_at')
            ->value('id');

        if ($existingOnCanonical) {
            DB::table('components_assets')
                ->where('component_serial_id', $serialId)
                ->update(['component_serial_id' => $existingOnCanonical]);

            DB::table('component_serials')
                ->where('id', $serialId)
                ->update(['deleted_at' => Carbon::now()]);

            return;
        }

        DB::table('component_serials')
            ->where('id', $serialId)
            ->update([
                'component_id' => $canonicalId,
                'updated_at' => now(),
            ]);
    }

    private function findOrCreateSerial(int $componentId, string $serial): int
    {
        $existingId = DB::table('component_serials')
            ->where('component_id', $componentId)
            ->where('serial', $serial)
            ->whereNull('deleted_at')
            ->value('id');

        if ($existingId) {
            return (int) $existingId;
        }

        return (int) DB::table('component_serials')->insertGetId([
            'component_id' => $componentId,
            'serial' => $serial,
            'purchase_date' => $this->parentPurchaseDate($componentId),
            'invoice_number' => null,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function parentPurchaseDate(int $componentId): ?string
    {
        $purchaseDate = DB::table('components')->where('id', $componentId)->value('purchase_date');

        return $purchaseDate ? (string) $purchaseDate : null;
    }

    private function linkCheckoutToSerial(int $componentId, int $serialId): void
    {
        $alreadyLinked = DB::table('components_assets')
            ->where('component_serial_id', $serialId)
            ->exists();

        if ($alreadyLinked) {
            return;
        }

        $checkoutId = DB::table('components_assets')
            ->where('component_id', $componentId)
            ->whereNull('component_serial_id')
            ->where('assigned_qty', 1)
            ->orderBy('id')
            ->value('id');

        if ($checkoutId) {
            DB::table('components_assets')
                ->where('id', $checkoutId)
                ->update(['component_serial_id' => $serialId]);
        }
    }
};
