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
        Schema::create('bank_other_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('bank_other_type_id');

            $table->date('date');

            // entry or payment
            $table->enum('type', ['entry', 'payment']);

            $table->decimal('amount', 15, 2);

            // Cash/Bank subledger used for debit or credit
            $table->unsignedBigInteger('payment_sub_ledger_id');

            $table->string('reference_no')->nullable();
            $table->text('description')->nullable();

            $table->unsignedBigInteger('journal_entry_id')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_other_entries');
    }
};
