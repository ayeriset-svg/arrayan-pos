<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; // Tambahkan ini untuk mengimpor DB

class Supplier extends Model
{
    use HasFactory;
    protected $table = 'supplier';
    // list kolom yang bisa diisi
    protected $fillable = ['id','kode_supplier','nama_supplier','nama_perusahaan','alamat','cp'];

    public function purchase()
    {
        return $this->hasMany(Purchase::class, 'id_supplier', 'id');
    }

    public static function getKodeSupplier()
    {
        // Use a transaction to ensure the code generation is atomic
        $kodeSupplier = \DB::transaction(function () {
            // Get the last supplier code from the database, ordered by descending to get the latest one
            $lastSupplier = \DB::table('supplier') // Ensure the table name is 'supplier'
                ->where('kode_supplier', 'like', 'SP-%') // Only consider codes starting with 'SP-'
                ->orderByRaw('CAST(SUBSTRING(kode_supplier, 4) AS UNSIGNED) DESC') // Order by numeric part after 'SP-'
                ->first();
    
            // Set the initial supplier number to 1 if no supplier exists
            $nextSupplierNumber = 1;
    
            // If there is an existing supplier code, extract the number and increment it
            if ($lastSupplier) {
                // Extract the number part from the last supplier code (skip 'SP-')
                $lastSupplierNumber = (int)substr($lastSupplier->kode_supplier, 3);
                $nextSupplierNumber = $lastSupplierNumber + 1;
            }
    
            // Create the new supplier code without padding zeros
            $kodeSupplier = 'SP-' . $nextSupplierNumber;
    
            return $kodeSupplier;
        });
    
        return $kodeSupplier;
    }    

}
