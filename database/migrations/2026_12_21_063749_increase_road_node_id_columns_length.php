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
         // Նախ հեռացնում ենք արտաքին բանալիները։
         Schema::table('road_edges', function (Blueprint $table) {
             $table->dropForeign(['from_node_id']);
             $table->dropForeign(['to_node_id']);
         });
     
         // Երկարացնում ենք node ID-ի դաշտը։
         Schema::table('road_nodes', function (Blueprint $table) {
             $table->string('id', 128)->change();
         });
     
         // Երկարացնում ենք edge-երի համապատասխան դաշտերը։
         Schema::table('road_edges', function (Blueprint $table) {
             $table->string('from_node_id', 128)->change();
             $table->string('to_node_id', 128)->change();
     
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
        //
    }
};
