<?php

use Illuminate\Support\Facades\Route;
use App\Models\Product;

Route::group(['middleware' => 'prevent-back-history'],function(){
	Route::get('/dashboard', 'DashboardController@index');
});

Route::get('/fetch-product-by-barcode/{barcode}', function($barcode) {
    $product = Product::where('kode', $barcode)->first();

    if ($product) {
        return response()->json([
            'success' => true,
            'product' => $product
        ]);
    } else {
        return response()->json(['success' => false]);
    }
});

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    // return view('welcome');
    return redirect('login');
});


Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard')->middleware(['auth']);
Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard.index')->middleware(['auth']);

// route untuk validasi login
Route::post('/validasi_login', [App\Http\Controllers\LoginController::class, 'show']);

// route ke master data coa
Route::resource('coa', App\Http\Controllers\CoaController::class);
Route::post('coa', [App\Http\Controllers\CoaController::class, 'store'])->name('coa.store')->middleware(['auth']);
Route::put('/coa/{id}/update', [App\Http\Controllers\CoaController::class, 'update'])->name('coa.update')->middleware(['auth']);
Route::get('/coa/destroy/{id}', [App\Http\Controllers\CoaController::class,'destroy'])->middleware(['auth']);

// route master data Customer
Route::resource('/customer', App\Http\Controllers\CustomerController::class)->middleware(['auth']);
Route::get('/customer/destroy/{id}', [App\Http\Controllers\CustomerController::class,'destroy'])->middleware(['auth']);

// route ke master data supplier
Route::resource('supplier', App\Http\Controllers\SupplierController::class)->middleware(['auth']);
Route::get('/supplier/destroy/{id}', [App\Http\Controllers\SupplierController::class,'destroy'])->middleware(['auth']);

// route ke master data produk
Route::resource('product', App\Http\Controllers\ProductController::class)->middleware(['auth']);
Route::get('/product/destroy/{id}', [App\Http\Controllers\ProductController::class,'destroy'])->middleware(['auth']);

// detail produk
Route::get('detail_product/{id}', [App\Http\Controllers\ProductController::class, 'show'])->name('detail_product.show')->middleware(['auth']);
Route::post('product/{id}/detail', [App\Http\Controllers\DetailProductController::class, 'storeDetail'])->name('product.storeDetail')->middleware(['auth']);
Route::get('product/detail/{id}/edit', [App\Http\Controllers\DetailProductController::class, 'editDetail'])->name('product.editDetail')->middleware(['auth']);
Route::put('product/detail/{id}', [App\Http\Controllers\DetailProductController::class, 'updateDetail'])->name('product.updateDetail')->middleware(['auth']);
Route::get('/detail_product/destroy/{id}', [App\Http\Controllers\DetailProductController::class,'destroy'])->middleware(['auth']);

// pos
Route::get('pos', [\App\Http\Controllers\PosController::class, 'index'])->name('pos.index')->middleware(['auth']);

// transaction penjualan
Route::get('transactions', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transactions.index')->middleware(['auth']);
Route::get('transactions/{transaction}/print_struck', [\App\Http\Controllers\TransactionController::class, 'print_struck'])->name('transactions.print_struck')->middleware(['auth']);
Route::post('transactions', [\App\Http\Controllers\TransactionController::class, 'store'])->name('transactions.store')->middleware(['auth']);
Route::get('transactions/{transaction}', [\App\Http\Controllers\TransactionController::class, 'show'])->name('transactions.show')->middleware(['auth']);

//route ke transaksi Purchase
Route::get('purchase', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('purchase.index')->middleware(['auth']);
Route::get('purchase/create', [App\Http\Controllers\PurchaseController::class, 'create'])->name('purchase.create')->middleware(['auth']);
Route::post('purchases', [App\Http\Controllers\PurchaseController::class, 'store'])->name('purchase.store')->middleware(['auth']);
Route::get('purchase/{purchase}', [App\Http\Controllers\PurchaseController::class, 'show'])->name('purchase.show')->middleware(['auth']);
Route::get('/purchase/{id}/edit', [App\Http\Controllers\PurchaseController::class, 'edit'])->name('purchase.edit')->middleware(['auth']);
Route::put('/purchase/{id}', [App\Http\Controllers\PurchaseController::class, 'update'])->name('purchase.update')->middleware(['auth']);

//route ke transaksi Purchase Retur
Route::get('/get-purchase-details/{purchaseId}', [App\Http\Controllers\PurchaseReturController::class, 'getPurchaseDetails'])->middleware(['auth']);
Route::get('purchase_retur', [\App\Http\Controllers\PurchaseReturController::class, 'index'])->name('purchase_retur.index')->middleware(['auth']);
Route::get('purchase_retur/create', [App\Http\Controllers\PurchaseReturController::class, 'create'])->name('purchase_retur.create')->middleware(['auth']);
Route::post('purchase_returs', [App\Http\Controllers\PurchaseReturController::class, 'store'])->name('purchase_retur.store')->middleware(['auth']);
Route::get('purchase_retur/{purchase_retur}', [App\Http\Controllers\PurchaseReturController::class, 'show'])->name('purchase_retur.show')->middleware(['auth']);
Route::get('/get-purchase-retur-details/{purchaseReturId}', [App\Http\Controllers\PurchaseReturController::class, 'getPurchaseReturDetails'])->middleware(['auth']);
Route::post('/purchase-retur/update/{id}', [App\Http\Controllers\PurchaseReturController::class, 'update'])->name('purchase_retur.update')->middleware(['auth']);

// laporan
Route::get('jurnal/umum', [App\Http\Controllers\JurnalController::class,'jurnalumum'])->middleware(['auth']);
Route::get('jurnal/viewdatajurnalumum/{periode}', [App\Http\Controllers\JurnalController::class,'viewdatajurnalumum'])->middleware(['auth']);
Route::get('jurnal/bukubesar', [App\Http\Controllers\JurnalController::class,'bukubesar'])->middleware(['auth']);
Route::get('jurnal/viewdatabukubesar/{periode}/{akun}', [App\Http\Controllers\JurnalController::class,'viewdatabukubesar'])->middleware(['auth']);

// reports
Route::get('reports/revenue', [\App\Http\Controllers\ReportController::class, 'revenue'])->name('reports.revenue')->middleware(['auth']);
Route::get('reports/purchase', [\App\Http\Controllers\ReportController::class, 'purchase'])->name('reports.purchase')->middleware(['auth']);
Route::get('reports/purchase_retur', [\App\Http\Controllers\ReportController::class, 'purchase_retur'])->name('reports.purchase_retur')->middleware(['auth']);
Route::get('reports/product_terjual', [\App\Http\Controllers\LapProductTerjualController::class, 'product_terjual'])->name('reports.product_terjual')->middleware(['auth']);
Route::get('print_pdf', [App\Http\Controllers\LapProductTerjualController::class, 'printPDF'])->name('print_pdf')->middleware(['auth']);

// Profile
Route::get('/profil', [App\Http\Controllers\UserController::class, 'profil'])->name('user.profil')->middleware(['auth']);
Route::post('/profil', [App\Http\Controllers\UserController::class, 'updateProfil'])->name('user.update_profil')->middleware(['auth']);

require __DIR__.'/auth.php';
