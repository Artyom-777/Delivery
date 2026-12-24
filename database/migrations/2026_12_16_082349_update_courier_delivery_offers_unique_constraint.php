<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courier_delivery_offers', function (Blueprint $table) {
            $table->unique(
                ['delivery_id', 'courier_id', 'round'],
                'courier_delivery_offers_delivery_courier_round_unique'
            );
        });
    }
    
    public function down(): void
    {
        Schema::table('courier_delivery_offers', function (Blueprint $table) {
            $table->dropUnique(
                'courier_delivery_offers_delivery_courier_round_unique'
            );
        });
    }
};
