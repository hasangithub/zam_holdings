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
        Schema::create('freight_currency_payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('freight_currency_payment_id');
            $table->unsignedBigInteger('freight_id');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freight_currency_payment_allocations');
    }
};
