<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
    
            $table->foreignId('restaurant_id')
                ->constrained()
                ->cascadeOnDelete();
    
            $table->foreignId('category_id')
                ->constrained()
                ->restrictOnDelete();
    
            $table->string('name');
            $table->string('image');
            $table->text('description')->nullable();
    
            $table->decimal('price', 10, 2);
            $table->decimal('discount_price', 10, 2)->nullable();
    
            $table->boolean('is_available')->default(true);
    
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
