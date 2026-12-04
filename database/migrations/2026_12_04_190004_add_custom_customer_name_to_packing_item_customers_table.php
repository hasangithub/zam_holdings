<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('packing_item_customers', function (Blueprint $table) {
            $table->string('custom_customer_name')->nullable()->after('customer_id');

            $table->unsignedBigInteger('customer_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('packing_item_customers', function (Blueprint $table) {
            $table->dropColumn('custom_customer_name');
        });
    }
};
