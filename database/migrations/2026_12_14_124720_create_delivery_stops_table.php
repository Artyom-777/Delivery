<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_stops', function (Blueprint $table) {
            $table->id();

            $table->foreignId('delivery_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('restaurant_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedInteger('sequence');

            $table->string('status')->default('pending');

            $table->timestamp('arrived_at')->nullable();

            $table->timestamp('picked_up_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['delivery_id', 'restaurant_id']
            );

            $table->unique(
                ['delivery_id', 'sequence']
            );

            $table->index(['delivery_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_stops');
    }
};
