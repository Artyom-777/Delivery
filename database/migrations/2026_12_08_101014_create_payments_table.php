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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
    
            $table->foreignId('order_id')
                ->constrained()
                ->restrictOnDelete();
    
            $table->string('provider');
            $table->string('transaction_id')->nullable();
    
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('AMD');
    
            $table->string('status')->default('pending');
    
            $table->timestamp('paid_at')->nullable();
    
            $table->json('metadata')->nullable();
    
            $table->timestamps();
    
            $table->unique(['provider', 'transaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
