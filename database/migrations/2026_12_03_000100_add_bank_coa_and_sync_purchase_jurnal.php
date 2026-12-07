<?php

use App\Models\Purchase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 1. Tambah akun Bank ke COA (dipakai jurnal pembelian dengan metode bayar Transfer).
 * 2. Tulis ulang jurnal semua pembelian yang sudah ada, supaya:
 *    - pembelian yang belum punya jurnal ikut tercatat,
 *    - jurnal lama yang memakai kode akun persediaan '102' (kode lama) ikut terkoreksi,
 *    - pembelian Transfer dikreditkan ke Bank, Tunai ke Kas.
 */
class AddBankCoaAndSyncPurchaseJurnal extends Migration
{
    public function up()
    {
        $kodeBank = config('akun.bank');

        $sudahAda = DB::table('coa')
            ->where('kode_akun', $kodeBank)
            ->orWhere('nama_akun', 'Bank')
            ->exists();

        if (!$sudahAda) {
            DB::table('coa')->insert([
                'kode_akun' => $kodeBank,
                'nama_akun' => 'Bank',
                'header_akun' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Purchase::orderBy('id')->each(function ($purchase) {
            Purchase::catatJurnal($purchase);
        });
    }

    public function down()
    {
        // Jurnal pembelian dibiarkan; hanya akun Bank yang dihapus bila belum dipakai jurnal.
        $kodeBank = config('akun.bank');
        if (!DB::table('jurnal')->where('kode_akun', $kodeBank)->exists()) {
            DB::table('coa')->where('kode_akun', $kodeBank)->where('nama_akun', 'Bank')->delete();
        }
    }
}
