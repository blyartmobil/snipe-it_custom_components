<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('component_serials')) {
            return;
        }

        Schema::create('component_serials', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('component_id')->index();
            $table->string('serial');
            $table->date('purchase_date')->nullable()->default(null);
            $table->string('invoice_number', 191)->nullable()->default(null);
            $table->decimal('purchase_cost', 13, 4)->nullable()->default(null);
            $table->text('notes')->nullable()->default(null);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['component_id', 'serial']);
            $table->engine = 'InnoDB';
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('component_serials');
    }
};
