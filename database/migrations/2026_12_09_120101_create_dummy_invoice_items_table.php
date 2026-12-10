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
    Schema::create('dummy_invoice_items', function (Blueprint $table) {
        $table->id();

        $table->unsignedBigInteger('dummy_invoice_id');

        // Original sale item; null when newly added
        $table->unsignedBigInteger('source_sale_item_id')->nullable();
        $table->unsignedBigInteger('item_id')->nullable();
        $table->text('description')->nullable();

        $table->decimal('qty', 15, 3)->default(0);
        $table->decimal('unit_price', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dummy_invoice_items');
    }
};
