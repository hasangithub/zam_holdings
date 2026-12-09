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
        Schema::create('staff_loans', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('employee_id');
            $table->string('loan_no')->unique();
            $table->date('loan_date');
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable();
            $table->enum('status', [
                'active',
                'closed',
                'cancelled'
            ])->default('active');

            $table->unsignedBigInteger('created_by')
                ->nullable();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_loans');
    }
};
