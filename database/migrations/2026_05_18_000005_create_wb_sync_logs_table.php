<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wb_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('entity');
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->unsignedInteger('pages_synced')->default(0);
            $table->unsignedInteger('rows_synced')->default(0);
            $table->string('status')->default('running');
            $table->longText('message')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wb_sync_logs');
    }
};
