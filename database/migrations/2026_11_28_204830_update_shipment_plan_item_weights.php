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
    Schema::table('shipment_plan_items', function (Blueprint $table) {
        $table->decimal('actual_weight', 15, 3)->default(0)->after('item_id');
    });

    Schema::table('shipment_plan_item_customers', function (Blueprint $table) {
        if (Schema::hasColumn('shipment_plan_item_customers', 'actual_weight')) {
            $table->dropColumn('actual_weight');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
