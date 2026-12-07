<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateJurnalsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('jurnal', function (Blueprint $table) {
            $table->increments('id');
            $table->string('id_transaksi', 50); // berisi kode dokumen: J-n, B-n, RB-n
            $table->integer('id_perusahaan')->nullable();
            $table->string('kode_akun');
            $table->dateTime('tgl_jurnal');
            $table->string('posisi_d_c');
            $table->decimal('nominal', 15, 2);
            $table->string('kelompok');
            $table->string('transaksi');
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
        Schema::dropIfExists('jurnal');
    }
}
