<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wb_incomes', function (Blueprint $table) {
            $table->id();
            $table->string('income_id', 32);
            $table->string('number')->nullable();
            $table->date('date')->nullable()->index();
            $table->date('last_change_date')->nullable();
            $table->string('supplier_article')->nullable();
            $table->string('tech_size')->nullable();
            $table->string('barcode', 32)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->decimal('total_price', 12, 2)->nullable();
            $table->date('date_close')->nullable();
            $table->string('warehouse_name')->nullable();
            $table->string('nm_id', 32)->nullable();
            $table->timestamps();

            $table->unique(
                ['income_id', 'barcode', 'supplier_article'],
                'wb_incomes_unique_row'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wb_incomes');
    }
};
