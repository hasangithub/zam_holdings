<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dummy_invoices', function (Blueprint $table) {
            $table->string('transaction_type')
                ->default('sales')
                ->after('invoice_id');

            $table->string('sales_type')
                ->nullable()
                ->after('transaction_type');

            $table->string('currency', 10)
                ->default('LKR')
                ->after('sales_type');
        });
    }

    public function down(): void
    {
        Schema::table('dummy_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'transaction_type',
                'sales_type',
                'currency',
            ]);
        });
    }
};