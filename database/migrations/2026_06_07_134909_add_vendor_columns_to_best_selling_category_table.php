<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('best_selling_category', function (Blueprint $table) {
            $table->string('vendor_type')->nullable()->after('restaurant_id');
            $table->unsignedBigInteger('vendor_id')->nullable()->after('vendor_type');
            $table->index(['vendor_type', 'vendor_id']);
        });
        // पुराने रेकॉर्ड्स के लिए डिफॉल्ट वैल्यू
        DB::table('best_selling_category')->update([
            'vendor_type' => 'food',
            'vendor_id' => DB::raw('(SELECT user_id FROM restaurants WHERE id = best_selling_category.restaurant_id)')
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('best_selling_category', function (Blueprint $table) {
            $table->dropColumn(['vendor_type', 'vendor_id']);
        });
    }
};
