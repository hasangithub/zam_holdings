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
    Schema::table('shipment_plan_item_customers', function (Blueprint $table) {

        $table->unsignedBigInteger('customer_id')->nullable()->change();

        $table->string('custom_customer_name')->nullable()->after('customer_id');
         $table->decimal('planned_weight', 15, 3)
            ->default(0)
            ->change();

        $table->decimal('actual_weight', 15, 3)
            ->default(0)
            ->after('planned_weight');
    });
}

public function down(): void
{
    Schema::table('shipment_plan_item_customers', function (Blueprint $table) {

        $table->dropColumn(['custom_customer_name', 'actual_weight']);

    });
}

};
