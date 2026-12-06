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
        Schema::create('product_and_service', function (Blueprint $table) {
            $table->bigIncrements('item_id');
            $table->string('item_name');
            $table->string('item_type');
            $table->boolean('is_primary_service')->default(false);
            $table->text('description')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->string('price_unit', 30)->default('/order');
            $table->string('available_for', 20)->default('Both');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_and_service');
    }
};
