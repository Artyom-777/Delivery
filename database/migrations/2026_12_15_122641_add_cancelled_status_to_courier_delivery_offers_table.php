<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
    
        DB::statement("
            ALTER TABLE courier_delivery_offers
            MODIFY status ENUM(
                'pending',
                'accepted',
                'rejected',
                'expired',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");
    }
    
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
    
        DB::statement("
            ALTER TABLE courier_delivery_offers
            MODIFY status ENUM(
                'pending',
                'accepted',
                'rejected',
                'expired'
            ) NOT NULL DEFAULT 'pending'
        ");
    }    
};