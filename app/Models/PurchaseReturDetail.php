<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturDetail extends Model
{
    use HasFactory;

    protected $table = 'purchase_retur_detail';
    protected $fillable = ['purchase_retur_id', 'kode', 'detail_product_id', 'quantity', 'tgl_expired', 'base_price', 'base_total'];

    // Relasi dengan Product berdasarkan kode
    public function product()
    {
        return $this->belongsTo(Product::class, 'kode', 'kode');
    }

    // Relasi dengan Purchase
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    // Relasi dengan PurchaseRetur
    public function purchase_retur()
    {
        return $this->belongsTo(PurchaseRetur::class, 'purchase_retur_id', 'id');
    }

    // Relasi dengan DetailProduct
    public function detailProduct()
    {
        return $this->belongsTo(DetailProduct::class, 'detail_product_id');
    }
}

