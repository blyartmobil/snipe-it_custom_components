<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->ensureSerialMetadataColumns();

        if (! Schema::hasColumn('components_assets', 'component_serial_id')) {
            Schema::table('components_assets', function (Blueprint $table) {
                $table->unsignedInteger('component_serial_id')
                    ->nullable()
                    ->default(null)
                    ->after('component_id')
                    ->index();
            });
        }

        DB::table('components')
            ->whereNotNull('serial')
            ->where('serial', '!=', '')
            ->orderBy('id')
            ->each(function ($component) {
                $serial = trim($component->serial);

                if ($serial === '') {
                    return;
                }

                $existingSerialId = DB::table('component_serials')
                    ->where('component_id', $component->id)
                    ->where('serial', $serial)
                    ->whereNull('deleted_at')
                    ->value('id');

                if ($existingSerialId) {
                    $serialId = $existingSerialId;
                } else {
                    $serialId = DB::table('component_serials')->insertGetId([
                        'component_id' => $component->id,
                        'serial' => $serial,
                        'purchase_date' => $component->purchase_date,
                        'notes' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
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
     * Existing installs may have created component_serials before metadata columns were added.
     */
    private function ensureSerialMetadataColumns(): void
    {
        if (! Schema::hasTable('component_serials')) {
            return;
        }

        Schema::table('component_serials', function (Blueprint $table) {
            if (! Schema::hasColumn('component_serials', 'purchase_date')) {
                $table->date('purchase_date')->nullable()->default(null)->after('serial');
            }

            if (! Schema::hasColumn('component_serials', 'invoice_number')) {
                $table->string('invoice_number', 191)->nullable()->default(null)->after('purchase_date');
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

        if (Schema::hasTable('component_serials')) {
            DB::table('component_serials')->delete();
        }
    }
};
