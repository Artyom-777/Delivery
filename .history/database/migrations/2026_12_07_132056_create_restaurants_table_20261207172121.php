<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
    
            $table->string('name');
            $table->string('image');
            $table->text('description')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
    
            $table->time('opening_time');
            $table->time('closing_time');
    
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
    
            $table->boolean('is_active')->default(true);
    
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
