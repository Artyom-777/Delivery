<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            if (!Schema::hasColumn('deliveries', 'restaurant_arrived_at')) {
                $table->timestamp('restaurant_arrived_at')->nullable();
            }
    
            if (!Schema::hasColumn('deliveries', 'customer_arrival_samples')) {
                $table->unsignedInteger('customer_arrival_samples')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'restaurant_arrived_at',
                'customer_arrival_samples',
            ]);
        });
    }
};
