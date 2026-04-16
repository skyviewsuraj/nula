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
        Schema::create('pharmacy_products', function (Blueprint $table) {
            $table->id();
            $table->string('user_id');
            $table->string('product_category')->nullable();
            $table->string('product_name');
            $table->decimal('price', 10, 2);
            $table->string('unit');
            $table->integer('quantity');
            $table->tinyInteger('status')->default(1);
            $table->text('description')->nullable();
            $table->json('product_img')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pharmacy_products');
    }
};
