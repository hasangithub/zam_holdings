<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dummy_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('customer_id');
            $table->string('supplier_name')->nullable()->after('customer_name');
        });

        Schema::table('dummy_invoice_items', function (Blueprint $table) {
            $table->unsignedBigInteger('source_purchase_item_id')->nullable()->after('source_sale_item_id');
        });
    }

    public function down(): void
    {
        Schema::table('dummy_invoice_items', function (Blueprint $table) {
            $table->dropColumn('source_purchase_item_id');
        });

        Schema::table('dummy_invoices', function (Blueprint $table) {
            $table->dropColumn(['supplier_id', 'supplier_name']);
        });
    }
};