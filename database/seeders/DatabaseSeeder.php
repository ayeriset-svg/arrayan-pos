<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Data awal minimal agar aplikasi bisa login & dipakai di lokal.
     *
     * @return void
     */
    public function run()
    {
        $now = now();

        // 1. User admin (ganti password setelah login lewat menu Profil)
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin',
            'email' => 'admin@arrayan.local',
            'password' => Hash::make('admin123'),
            'level' => 1,
            'foto' => '/Sleekadmin/assets/img/default-avatar.jpg',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 2. Role user (dibaca saat login oleh Akses::getGrupUser)
        DB::table('users_kelompok')->insert([
            'id_user' => $adminId,
            'kelompok' => 'admin',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // 3. Akun COA yang dipakai jurnal otomatis (kodenya diatur di config/akun.php):
        //    penjualan  : D kas        / K penjualan
        //    pembelian  : D persediaan / K kas (tunai) atau K bank (transfer)
        //    retur beli : kas <-> persediaan
        DB::table('coa')->insert([
            ['kode_akun' => config('akun.kas'), 'nama_akun' => 'Kas', 'header_akun' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['kode_akun' => config('akun.bank'), 'nama_akun' => 'Bank', 'header_akun' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['kode_akun' => config('akun.persediaan'), 'nama_akun' => 'Persediaan', 'header_akun' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['kode_akun' => config('akun.penjualan'), 'nama_akun' => 'Penjualan', 'header_akun' => '4', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
