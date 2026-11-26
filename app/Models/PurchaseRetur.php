<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRetur extends Model
{
    use HasFactory;
    protected $table = 'purchase_retur';
    
    // List kolom yang bisa diisi
    protected $fillable = ['id', 'purchase_retur_id','status','purchase_id', 'tgl_retur', 'keterangan', 'supplier_id', 'nama_perusahaan', 'total_price'];

    // Relasi dengan PurchaseReturDetail
    public function purchase_retur_details()
    {
        return $this->hasMany(PurchaseReturDetail::class, 'purchase_retur_id', 'id');
    }

    // Relasi dengan Supplier
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    // Relasi dengan Product
    public function product()
    {
        return $this->belongsTo(Product::class, 'kode_produk', 'kode');
    }
}
