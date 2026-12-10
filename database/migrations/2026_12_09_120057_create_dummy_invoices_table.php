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
    Schema::create('dummy_invoices', function (Blueprint $table) {
        $table->id();

        $table->unsignedBigInteger('branch_id')->nullable();

        // Original real invoice ID
        $table->unsignedBigInteger('invoice_id');
        $table->string('dummy_invoice_no')->unique();
        $table->date('invoice_date')->nullable();
        $table->unsignedBigInteger('customer_id')->nullable();
        $table->string('customer_name')->nullable();

        $table->decimal('subtotal', 15, 2)->default(0);
        $table->decimal('discount', 15, 2)->default(0);
        $table->decimal('total', 15, 2)->default(0);

        $table->text('note')->nullable();

        $table->enum('status', ['Draft', 'Issued'])->default('Draft');

        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dummy_invoices');
    }
};
