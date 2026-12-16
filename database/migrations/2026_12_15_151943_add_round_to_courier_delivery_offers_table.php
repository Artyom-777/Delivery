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
        Schema::table('courier_delivery_offers', function (Blueprint $table) {
            $table->unsignedTinyInteger('round')
                ->default(1)
                ->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courier_delivery_offers', function (Blueprint $table) {
            $table->dropColumn('round');
        });
    }
};
