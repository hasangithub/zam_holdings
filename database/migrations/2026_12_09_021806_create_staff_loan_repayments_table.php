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
        Schema::create('staff_loan_repayments', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('staff_loan_id');
            $table->date('repayment_date');
            $table->decimal('amount', 15, 2);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();

            // Manual repayment or future payroll deduction
            $table->enum('source', [
                'manual',
                'payroll'
            ])->default('manual');

            // For future payroll integration
            $table->unsignedBigInteger('payroll_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_loan_repayments');
    }
};
