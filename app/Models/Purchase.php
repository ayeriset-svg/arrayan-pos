<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Support\Facades\DB;

class Purchase extends Model
{
    use HasFactory;
    protected $table = 'purchase';
    protected $fillable = ['id','purchase_id','tgl_beli','keterangan','supplier_id','nama_perusahaan','metode_bayar','total_price'];

    // Relasi dengan PurchaseDetail
    public function purchase_details()
    {
        return $this->hasMany(PurchaseDetail::class, 'purchase_id');
    }

    // Relasi dengan Supplier
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    // Relasi dengan Product melalui PurchaseDetail
    public function products()
    {
        return $this->hasManyThrough(Product::class, PurchaseDetail::class, 'purchase_id', 'kode', 'id', 'kode');
    }

    /**
     * Akun uang untuk sebuah metode bayar (dipakai pembelian & penjualan):
     * Tunai -> Kas, non-tunai (Transfer, QRIS) -> Bank.
     */
    public static function akunPembayaran($metodeBayar)
    {
        return strcasecmp(trim((string) $metodeBayar), 'Tunai') === 0
            ? config('akun.kas')
            : config('akun.bank');
    }

    /**
     * Catat (atau tulis ulang) jurnal untuk satu pembelian:
     *   D Persediaan       nominal = total pembelian
     *   K Kas / Bank       nominal = total pembelian
     * Jurnal lama milik pembelian ini dihapus dulu, jadi aman dipanggil saat simpan maupun edit.
     */
    public static function catatJurnal(Purchase $purchase)
    {
        DB::table('jurnal')
            ->where('id_transaksi', $purchase->purchase_id)
            ->where('transaksi', 'pembelian')
            ->delete();

        $nominal = (float) $purchase->total_price;
        if ($nominal <= 0) {
            return;
        }

        $tgl = \Carbon\Carbon::parse($purchase->tgl_beli)->format('Y-m-d');
        $now = now();

        foreach ([[config('akun.persediaan'), 'd'], [self::akunPembayaran($purchase->metode_bayar), 'c']] as [$akun, $posisi]) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase->purchase_id,
                'kode_akun' => $akun,
                'tgl_jurnal' => $tgl,
                'posisi_d_c' => $posisi,
                'nominal' => $nominal,
                'kelompok' => 1,
                'transaksi' => 'pembelian',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}

