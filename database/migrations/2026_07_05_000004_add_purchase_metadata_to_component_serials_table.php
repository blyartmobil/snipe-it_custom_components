<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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

        // Backfill unit purchase dates from the parent component where available.
        DB::table('component_serials')
            ->whereNull('purchase_date')
            ->orderBy('id')
            ->each(function ($serial) {
                $purchaseDate = DB::table('components')
                    ->where('id', $serial->component_id)
                    ->value('purchase_date');

                if ($purchaseDate) {
                    DB::table('component_serials')
                        ->where('id', $serial->id)
                        ->update(['purchase_date' => $purchaseDate]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('component_serials')) {
            return;
        }

        Schema::table('component_serials', function (Blueprint $table) {
            if (Schema::hasColumn('component_serials', 'invoice_number')) {
                $table->dropColumn('invoice_number');
            }

            if (Schema::hasColumn('component_serials', 'purchase_date')) {
                $table->dropColumn('purchase_date');
            }
        });
    }
};
