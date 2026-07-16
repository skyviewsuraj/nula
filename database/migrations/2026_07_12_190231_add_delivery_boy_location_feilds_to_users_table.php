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
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('current_lat', 10, 8)->nullable()->after('address');
            $table->decimal('current_lng', 11, 8)->nullable()->after('current_lat');
            $table->timestamp('last_location_update')->nullable()->after('current_lng');
            $table->string('driver_status')->default('offline')->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
             $table->dropColumn(['current_lat', 'current_lng', 'last_location_update', 'driver_status']);
        });
    }
};
