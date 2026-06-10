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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('vendor_type')->nullable()->after('user_id'); // 'food', 'pharmacy', 'grocery', 'florist'
            $table->unsignedBigInteger('vendor_id')->nullable()->after('vendor_type');
            $table->index(['vendor_type', 'vendor_id']);
        });

        DB::table('orders')->whereNotNull('restaurant_id')->update([
            'vendor_type' => 'food',
            'vendor_id'   => DB::raw('(SELECT user_id FROM restaurants WHERE id = orders.restaurant_id)')
        ]);

        Schema::table('order_line_items', function (Blueprint $table) {
            $table->string('item_type')->nullable()->after('order_id'); // 'menu_item' or 'product'
            $table->unsignedBigInteger('item_id')->nullable()->after('item_type');
        });

        DB::table('order_line_items')->whereNotNull('menu_item_id')->update([
            'item_type' => 'menu_item',
            'item_id'   => DB::raw('menu_item_id')
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['vendor_type', 'vendor_id']);
        });
    }
};
