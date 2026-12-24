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
        Schema::create('road_nodes', function (Blueprint $table) {
            $table->string('id', 128)->primary();
            $table->decimal('latitude', 12, 8);
            $table->decimal('longitude', 12, 8);
            $table->timestamps();
    
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('road_nodes');
    }
};
