<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\DetailProduct;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Menyediakan data produk kadaluarsa untuk semua view
        View::composer('*', function ($view) {
            // Ambil produk dengan tgl_expired <= hari ini
            $expiredProducts = DetailProduct::whereDate('tgl_expired', '<=', Carbon::today())->get();
            $expiredCount = $expiredProducts->count();

            // Kirim data ke semua view
            $view->with('expiredCount', $expiredCount)
                 ->with('expiredProducts', $expiredProducts);
        });
    }
}
