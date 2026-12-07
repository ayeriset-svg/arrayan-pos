<?php

namespace App\Http\Controllers;

use App\Models\Coa;
use App\Http\Requests\StoreCoaRequest;
use App\Http\Requests\UpdateCoaRequest;
use Illuminate\Http\Request;

class CoaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    
    public function index()
    {
        $coa = Coa::all();
        return view('coa.index',
                    [
                        'coa' => $coa
                    ]
                );
    }
 
    public function store(Request $request)
    {
        // Validasi data input
        $request->validate([
            'nama_akun' => 'required',
            'header_akun' => 'required|integer|min:1',
        ]);

        // nama_akun unique di database: cegah error SQL dengan pesan yang jelas
        if (Coa::where('nama_akun', $request->input('nama_akun'))->exists()) {
            return redirect()->route('coa.index')->with([
                'message' => 'Nama akun sudah ada!',
                'alert-type' => 'error'
            ]);
        }

        // Kode akun dibuat otomatis: header + nomor urut 2 digit (header 1 -> 101, 102, ...)
        $kodeAkun = $this->generateKodeAkun($request->input('header_akun'));
        if ($kodeAkun === null) {
            return redirect()->route('coa.index')->with([
                'message' => 'Kode akun untuk header ini sudah penuh (maks. 99 akun)!',
                'alert-type' => 'error'
            ]);
        }

        // Membuat data coa baru
        $coa = new Coa();
        $coa->kode_akun = $kodeAkun;
        $coa->nama_akun = $request->input('nama_akun');
        $coa->header_akun = $request->input('header_akun');
        $coa->save();
 
        // Menampilkan notifikasi sukses
        $notification = array(
            'message' => 'Data coa berhasil ditambah!',
            'alert-type' => 'success'
        );
 
        // Redirect ke halaman coa dengan pesan sukses
        return redirect()->route('coa.index')->with($notification);
    }
 
    /**
     * Kode akun berikutnya untuk sebuah header: header + 2 digit urut.
     * Contoh: header 1 dengan akun 101 & 102 sudah ada -> 103. Null jika sudah 99.
     */
    private function generateKodeAkun($header)
    {
        $header = (string) (int) $header;

        $lastNumber = Coa::where('kode_akun', 'like', $header . '__')
            ->whereRaw('CHAR_LENGTH(kode_akun) = ?', [strlen($header) + 2])
            ->pluck('kode_akun')
            ->map(function ($kode) use ($header) {
                return (int) substr($kode, strlen($header));
            })
            ->max() ?? 0;

        $next = $lastNumber + 1;
        if ($next > 99) {
            return null;
        }

        return $header . str_pad($next, 2, '0', STR_PAD_LEFT);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kode_akun' => 'required',
            'nama_akun' => 'required',
            'header_akun' => 'required',
        ]);

        // Cek apakah kode akun sudah ada, kecuali untuk akun yang sedang diupdate
        $duplicate = Coa::where('kode_akun', $request->input('kode_akun'))
                        ->where('id', '!=', $id) // Pastikan tidak memeriksa akun yang sedang diupdate
                        ->exists();

        if ($duplicate) {
            // Jika kode akun sudah ada, redirect kembali dengan pesan error
            $notification = array(
                'message' => 'Kode akun sudah ada!',
                'alert-type' => 'error'
            );
            return redirect()->route('coa.index')->with($notification);
        }
 
        // Cari coa berdasarkan ID
        $coa = Coa::findOrFail($id);

        // Kode akun yang sudah dipakai jurnal / jurnal otomatis tidak boleh diganti,
        // karena jurnal menyimpan kode akunnya (laporan akan kehilangan nama akun).
        if ($request->input('kode_akun') !== $coa->kode_akun && $this->akunDipakai($coa)) {
            return redirect()->route('coa.index')->with([
                'message' => 'Kode akun ' . $coa->kode_akun . ' sudah dipakai jurnal, tidak bisa diganti. Nama akun masih boleh diubah.',
                'alert-type' => 'error'
            ]);
        }
 
        // Update data coa
        $coa->kode_akun = $request->input('kode_akun');
        $coa->nama_akun = $request->input('nama_akun');
        $coa->header_akun = $request->input('header_akun');
         
        // Simpan perubahan
        $coa->save();  // Hanya satu kali save, karena sudah memodifikasi data
 
        // Menampilkan notifikasi sukses
        $notification = array(
            'message' => 'Data COA berhasil diubah!',
            'alert-type' => 'success'
        );
 
        // Redirect kembali ke halaman coa dengan pesan sukses
        return redirect()->route('coa.index')->with($notification);
    }
 
    /** Akun dipakai bila ada di tabel jurnal atau dipakai jurnal otomatis (config/akun.php). */
    private function akunDipakai(Coa $coa)
    {
        return in_array($coa->kode_akun, array_map('strval', config('akun')), true)
            || \DB::table('jurnal')->where('kode_akun', $coa->kode_akun)->exists();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //hapus dari database
        $coa = Coa::findOrFail($id);

        if ($this->akunDipakai($coa)) {
            return redirect()->route('coa.index')->with([
                'message' => 'Akun ' . $coa->nama_akun . ' sudah dipakai jurnal / jurnal otomatis, tidak bisa dihapus.',
                'alert-type' => 'error'
            ]);
        }

        $coa->delete();

        $notification = array(
            'message' => 'Data coa berhasil dihapus!',
            'alert-type' => 'success'
        );

        return redirect()->route('coa.index')->with($notification);
    }


}
