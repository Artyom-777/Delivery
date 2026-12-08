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
        Schema::create('courier_profiles', function (Blueprint $table) {
            $table->id();
    
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();
    
            $table->string('approval_status', 20)
                ->default('pending');
    
            $table->boolean('is_available')
                ->default(false);
    
            $table->string('vehicle_type')->nullable();
    
            $table->timestamps();
        });
    }php artisan migrate

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_profiles');
    }
};
