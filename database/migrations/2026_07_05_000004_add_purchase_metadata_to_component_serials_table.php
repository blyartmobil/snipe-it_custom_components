<?php

use Database\Migrations\Concerns\BackfillsComponentSerialMetadata;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures all financial/metadata columns exist and backfills any serial rows that
 * are still missing purchase date, unit cost, or invoice number from their parent
 * component. Safe to run after consolidation and legacy serial import migrations.
 */
return new class extends Migration
{
    use BackfillsComponentSerialMetadata;

    public function up(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        $this->ensureComponentSerialMetadataColumns();
        $this->backfillComponentSerialMetadataFromComponents();
    }

    public function down(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        Schema::table('component_serials', function (Blueprint $table) {
            if (Schema::hasColumn('component_serials', 'purchase_cost')) {
                $table->dropColumn('purchase_cost');
            }

            if (Schema::hasColumn('component_serials', 'invoice_number')) {
                $table->dropColumn('invoice_number');
            }

            if (Schema::hasColumn('component_serials', 'purchase_date')) {
                $table->dropColumn('purchase_date');
            }
        });
    }
};
