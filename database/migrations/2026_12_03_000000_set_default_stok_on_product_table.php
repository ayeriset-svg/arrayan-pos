<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Form tambah produk tidak mengirim 'stok' (stok dikelola per batch di detail_product),
 * sehingga insert gagal: "Field 'stok' doesn't have a default value".
 * Pakai raw SQL karena ->change() butuh doctrine/dbal yang tidak terpasang.
 */
class SetDefaultStokOnProductTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE `product` MODIFY `stok` VARCHAR(11) NOT NULL DEFAULT '0'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE `product` MODIFY `stok` VARCHAR(11) NOT NULL");
    }
}
