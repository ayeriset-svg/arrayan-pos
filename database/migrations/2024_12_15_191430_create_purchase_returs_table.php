<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseRetursTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('purchase_retur', function (Blueprint $table) {
            $table->increments('id');
            $table->string('purchase_retur_id', 50);
            $table->string('purchase_id', 50);
            $table->date('tgl_retur');
            $table->string('status', 20)->default('Proses'); // Proses / Selesai
            $table->string('keterangan',100)->nullable();
            $table->string('supplier_id',50);
            $table->string('nama_perusahaan',50);
            $table->decimal('total_price', 15, 2);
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
        Schema::dropIfExists('purchase_retur');
    }
}
