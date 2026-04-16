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
            $table->enum('deactivation_status', [
                'pending',
                'approved',
                'rejected'
            ])->nullable()->after('remember_token');

            $table->text('deactivation_reason')
                  ->nullable()
                  ->after('deactivation_status');

            $table->timestamp('deactivated_at')
                  ->nullable()
                  ->after('deactivation_reason');

        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'deactivation_status',
                'deactivation_reason',
                'deactivated_at'
            ]);
        });
    }
};
