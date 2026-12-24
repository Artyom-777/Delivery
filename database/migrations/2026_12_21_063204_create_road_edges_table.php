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
         Schema::create('road_edges', function (Blueprint $table) {
             $table->bigIncrements('id');
     
             $table->string('from_node_id', 64);
             $table->string('to_node_id', 64);
     
             $table->unsignedBigInteger('way_id');
             $table->string('highway', 50);
     
             $table->decimal('distance_meters', 10, 2);
     
             $table->timestamps();
     
             $table->index('from_node_id');
             $table->index('to_node_id');
             $table->index('way_id');
     
             $table->foreign('from_node_id')
                 ->references('id')
                 ->on('road_nodes')
                 ->cascadeOnDelete();
     
             $table->foreign('to_node_id')
                 ->references('id')
                 ->on('road_nodes')
                 ->cascadeOnDelete();
         });
     }
     

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('road_edges');
    }
};
