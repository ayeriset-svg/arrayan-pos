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
}

