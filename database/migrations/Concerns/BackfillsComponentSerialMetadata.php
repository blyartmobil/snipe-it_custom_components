<?php

namespace Database\Migrations\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait BackfillsComponentSerialMetadata
{
    protected function componentSerialsTableExists(): bool
    {
        return Schema::hasTable('component_serials');
    }

    /**
     * Ensure metadata columns exist on upgrades that created component_serials
     * before the consolidated schema was introduced.
     */
    protected function ensureComponentSerialMetadataColumns(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        Schema::table('component_serials', function (Blueprint $table) {
            if (! Schema::hasColumn('component_serials', 'purchase_date')) {
                $table->date('purchase_date')->nullable()->default(null)->after('serial');
            }

            if (! Schema::hasColumn('component_serials', 'invoice_number')) {
                $table->string('invoice_number', 191)->nullable()->default(null)->after('purchase_date');
            }

            if (! Schema::hasColumn('component_serials', 'purchase_cost')) {
                $table->decimal('purchase_cost', 13, 4)->nullable()->default(null)->after('invoice_number');
            }
        });
    }

    /**
     * Build serial row attributes from a legacy components table row.
     *
     * @return array<string, mixed>
     */
    protected function serialAttributesFromComponent(object $component): array
    {
        $invoiceNumber = $component->order_number ?? null;

        return [
            'purchase_date' => $component->purchase_date ?? null,
            'purchase_cost' => $component->purchase_cost ?? null,
            'invoice_number' => $invoiceNumber !== null && $invoiceNumber !== ''
                ? (string) $invoiceNumber
                : null,
        ];
    }

    /**
     * Backfill null serial metadata from the parent component row.
     */
    protected function backfillComponentSerialMetadataFromComponents(): void
    {
        if (! $this->componentSerialsTableExists()) {
            return;
        }

        DB::table('component_serials')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function ($serial) {
                $component = DB::table('components')
                    ->where('id', $serial->component_id)
                    ->first();

                if (! $component) {
                    return;
                }

                $updates = [];

                if ($serial->purchase_date === null && $component->purchase_date) {
                    $updates['purchase_date'] = $component->purchase_date;
                }

                if ($serial->purchase_cost === null && $component->purchase_cost !== null) {
                    $updates['purchase_cost'] = $component->purchase_cost;
                }

                if ($serial->invoice_number === null && $component->order_number !== null && $component->order_number !== '') {
                    $updates['invoice_number'] = (string) $component->order_number;
                }

                if ($updates !== []) {
                    $updates['updated_at'] = now();

                    DB::table('component_serials')
                        ->where('id', $serial->id)
                        ->update($updates);
                }
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function mergeSerialAttributesFromComponent(object $serial, object $component): array
    {
        $updates = [];
        $source = $this->serialAttributesFromComponent($component);

        if ($serial->purchase_date === null && $source['purchase_date']) {
            $updates['purchase_date'] = $source['purchase_date'];
        }

        if ($serial->purchase_cost === null && $source['purchase_cost'] !== null) {
            $updates['purchase_cost'] = $source['purchase_cost'];
        }

        if ($serial->invoice_number === null && $source['invoice_number']) {
            $updates['invoice_number'] = $source['invoice_number'];
        }

        return $updates;
    }
}
