<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wb_orders', function (Blueprint $table) {
            $table->id();
            $table->string('g_number');
            $table->dateTime('date')->nullable();
            $table->date('last_change_date')->nullable();
            $table->string('supplier_article')->nullable();
            $table->string('tech_size')->nullable();
            $table->string('barcode', 32)->nullable();
            $table->decimal('total_price', 12, 2)->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->string('warehouse_name')->nullable();
            $table->string('oblast')->nullable();
            $table->string('income_id', 32)->nullable();
            $table->string('odid')->nullable();
            $table->string('nm_id', 32)->nullable();
            $table->string('subject')->nullable();
            $table->string('category')->nullable();
            $table->string('brand')->nullable();
            $table->boolean('is_cancel')->nullable();
            $table->dateTime('cancel_dt')->nullable();
            $table->timestamps();

            $table->unique(
                ['g_number', 'barcode', 'last_change_date', 'nm_id', 'odid'],
                'wb_orders_unique_row'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wb_orders');
    }
};
