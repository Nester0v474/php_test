<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wb_stocks', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->date('last_change_date')->nullable();
            $table->string('supplier_article')->nullable();
            $table->string('tech_size')->nullable();
            $table->string('barcode', 32)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->boolean('is_supply')->nullable();
            $table->boolean('is_realization')->nullable();
            $table->unsignedInteger('quantity_full')->nullable();
            $table->string('warehouse_name')->nullable();
            $table->unsignedInteger('in_way_to_client')->nullable();
            $table->unsignedInteger('in_way_from_client')->nullable();
            $table->string('nm_id', 32)->nullable();
            $table->string('subject')->nullable();
            $table->string('category')->nullable();
            $table->string('brand')->nullable();
            $table->string('sc_code', 32)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('discount')->nullable();
            $table->timestamps();

            $table->unique(
                ['date', 'barcode', 'warehouse_name', 'nm_id', 'supplier_article'],
                'wb_stocks_unique_row'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wb_stocks');
    }
};
