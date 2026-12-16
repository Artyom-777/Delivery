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
        Schema::create('courier_delivery_offers', function (Blueprint $table) {
            $table->id();
        
            $table->foreignId('delivery_id')
                ->constrained()
                ->cascadeOnDelete();
        
            $table->foreignId('courier_id')
                ->constrained('users')
                ->cascadeOnDelete();
        
            $table->enum('status', [
                'pending',
                'accepted',
                'rejected',
                'expired',
            ])->default('pending');
        
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
        
            $table->timestamps();
        
            $table->unique(
                ['delivery_id', 'courier_id', 'round'],
                'courier_delivery_offers_delivery_courier_round_unique'
            );
        
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_delivery_offers');
    }
};
