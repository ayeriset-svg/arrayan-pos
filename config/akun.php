<?php

/*
|--------------------------------------------------------------------------
| Kode akun COA untuk jurnal otomatis
|--------------------------------------------------------------------------
|
| Dipakai saat transaksi membuat jurnal:
|   Penjualan tunai        : D kas         / K penjualan   (TransactionController)
|   Penjualan QRIS/transfer: D bank        / K penjualan   (TransactionController)
|   Pembelian tunai        : D persediaan  / K kas         (Purchase::catatJurnal)
|   Pembelian transfer     : D persediaan  / K bank        (Purchase::catatJurnal)
|   Retur pembelian        : D kas         / K persediaan  (PurchaseReturController)
|
| Nilai harus SAMA dengan kolom "Kode Akun" di menu Master Data > Chart Of Accounts.
| Jika kode akun di COA diubah, ubah juga di sini lalu jalankan: php artisan config:clear
|
*/

return [
    'kas' => '101',
    'bank' => '102',
    'persediaan' => '113',
    'penjualan' => '401',
];
