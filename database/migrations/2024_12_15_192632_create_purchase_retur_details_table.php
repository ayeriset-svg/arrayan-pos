<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseReturDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_retur_detail', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_retur_id',50);
            $table->string('kode',50);
            $table->string('detail_product_id',50);
            $table->integer('quantity');
            $table->date('tgl_expired');
            $table->decimal('base_price',15, 2);
            $table->decimal('base_total', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('purchase_retur_detail');
    }
}
