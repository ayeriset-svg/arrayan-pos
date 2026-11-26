<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseDetail extends Model
{
    use HasFactory;

    protected $table = 'purchase_details';
    protected $fillable = ['purchase_id', 'kode', 'detail_product_id', 'quantity', 'tgl_expired', 'base_price', 'base_total'];

    // Relasi dengan product berdasarkan kode
    public function product()
    {
        return $this->belongsTo(Product::class, 'kode', 'kode');
    }

    // Relasi dengan purchase
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    public function detailProduct()
    {
        return $this->belongsTo(DetailProduct::class, 'detail_product_id');
    }
}
