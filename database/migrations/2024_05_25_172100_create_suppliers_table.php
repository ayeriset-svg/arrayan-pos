<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSuppliersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('supplier', function (Blueprint $table) { // model Supplier memakai tabel 'supplier'
            $table->id();
            $table->string('kode_supplier',6);
            $table->string('nama_supplier',50);
            $table->string('nama_perusahaan',50);
            $table->string('alamat',50);
            $table->string('cp',15);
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
        Schema::dropIfExists('supplier');
    }
}
