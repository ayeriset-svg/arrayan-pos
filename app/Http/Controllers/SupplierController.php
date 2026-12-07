<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;

use Illuminate\Foundation\Http\FormRequest;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //query data
        $supplier = Supplier::all();
        return view('supplier.view',
                    [
                        'supplier' => $supplier
                    ]
                  );
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // kode supplier tidak ditampilkan di form; dibuat otomatis saat store()
        return view('supplier/create');
        // return view('supplier/view');
    }
    

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreSupplierRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreSupplierRequest $request)
    {
        //digunakan untuk validasi kemudian kalau ok tidak ada masalah baru disimpan ke db
        $validated = $request->validate([
            'nama_supplier' => 'required',
            'nama_perusahaan' => 'required',
            'alamat' => 'required',
            'cp' => 'required',
        ]);

        // kode supplier dibuat otomatis di server (format SP-n)
        $validated['kode_supplier'] = Supplier::getKodeSupplier();

        // masukkan ke db
        Supplier::create($validated);
        
        $notification = array(
            'message' => 'Data supplier berhasil ditambah!',
            'alert-type' => 'success'
        );
 
        return redirect()->route('supplier.index')->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Supplier  $supplier
     * @return \Illuminate\Http\Response
     */
    public function show(Supplier $supplier)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Supplier  $supplier
     * @return \Illuminate\Http\Response
     */
    public function edit(Supplier $supplier)
    {
        return view('supplier.edit', compact('supplier'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateSupplierRequest  $request
     * @param  \App\Models\Supplier  $supplier
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier)
    {
        //digunakan untuk validasi kemudian kalau ok tidak ada masalah baru diupdate ke db
        $validated = $request->validate([
            'kode_supplier' => 'required',
            'nama_supplier' => 'required|max:255',
            'nama_perusahaan' => 'required|max:255',
            'alamat' => 'required',
            'cp' => 'required',
        ]);
    
        $supplier->update($validated);
    
        $notification = array(
            'message' => 'Data supplier berhasil diubah!',
            'alert-type' => 'success'
        );

        return redirect()->route('supplier.index')->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Supplier  $supplier
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //hapus dari database
        $supplier = Supplier::findOrFail($id);

        // Supplier yang punya pembelian/retur tidak boleh dihapus (daftar pembelian jadi error)
        if (\App\Models\Purchase::where('supplier_id', $supplier->id)->exists()
            || \App\Models\PurchaseRetur::where('supplier_id', $supplier->id)->exists()) {
            return redirect()->route('supplier.index')->with([
                'message' => 'Supplier ini sudah punya data pembelian, tidak bisa dihapus.',
                'alert-type' => 'error'
            ]);
        }

        $supplier->delete();

        $notification = array(
            'message' => 'Data supplier berhasil dihapus!',
            'alert-type' => 'success'
        );

        return redirect()->route('supplier.index')->with($notification);
    }

}
