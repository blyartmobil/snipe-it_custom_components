<?php

use Database\Migrations\Concerns\BackfillsComponentSerialMetadata;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use BackfillsComponentSerialMetadata;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->ensureComponentSerialMetadataColumns();

        if (! Schema::hasColumn('components_assets', 'component_serial_id')) {
            Schema::table('components_assets', function (Blueprint $table) {
                $table->unsignedInteger('component_serial_id')
                    ->nullable()
                    ->default(null)
                    ->after('component_id')
                    ->index();
            });
        }

        $this->migrateLegacyComponentSerials();
    }

    /**
     * Import legacy components.serial values into component_serials, carrying over
     * purchase date, unit cost, and order number from the parent component row.
     */
    private function migrateLegacyComponentSerials(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        DB::table('components')
            ->whereNull('deleted_at')
            ->whereNotNull('serial')
            ->where('serial', '!=', '')
            ->orderBy('id')
            ->each(function ($component) {
                $serial = trim((string) $component->serial);

                if ($serial === '') {
                    return;
                }

                $attributes = array_merge(
                    [
                        'component_id' => $component->id,
                        'serial' => $serial,
                        'notes' => null,
                    ],
                    $this->serialAttributesFromComponent($component)
                );

                $existingSerial = DB::table('component_serials')
                    ->where('component_id', $component->id)
                    ->where('serial', $serial)
                    ->whereNull('deleted_at')
                    ->first();

                if ($existingSerial) {
                    $updates = $this->mergeSerialAttributesFromComponent($existingSerial, $component);

                    if ($updates !== []) {
                        $updates['updated_at'] = now();

                        DB::table('component_serials')
                            ->where('id', $existingSerial->id)
                            ->update($updates);
                    }

                    $serialId = (int) $existingSerial->id;
                } else {
                    $serialId = (int) DB::table('component_serials')->insertGetId(array_merge($attributes, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }

                // One legacy serial maps to one serialized unit; link at most one qty=1 checkout.
                $checkoutId = DB::table('components_assets')
                    ->where('component_id', $component->id)
                    ->where('assigned_qty', 1)
                    ->whereNull('component_serial_id')
                    ->orderBy('id')
                    ->value('id');

                if ($checkoutId) {
                    DB::table('components_assets')
                        ->where('id', $checkoutId)
                        ->update(['component_serial_id' => $serialId]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('components_assets', 'component_serial_id')) {
            Schema::table('components_assets', function (Blueprint $table) {
                $table->dropColumn('component_serial_id');
            });
        }

        if ($this->componentSerialsTableExists()) {
            DB::table('component_serials')->delete();
        }
    }
};
