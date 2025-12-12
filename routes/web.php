<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Redirect;
use App\Http\Controllers\ManageInventoryController;
use App\Http\Controllers\ManageProductsController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleHistoryController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ProductHistoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\OtpController;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


// Route::get('/otp/verify', [OtpController::class, 'showVerifyForm'])->name('otp.verify');
// Route::post('/otp/verify', [OtpController::class, 'verifyOtp'])->name('otp.verify.submit');
// Route::post('/password/otp-send', [OtpController::class, 'sendOtp'])->name('otp.send');

// Send OTP
Route::post('/password/otp-send', [OtpController::class, 'sendOtp'])->name('otp.send');

// OTP Verify Page
Route::get('/otp/verify', [OtpController::class, 'showVerifyForm'])->name('otp.verify');
Route::post('/otp/verify', [OtpController::class, 'verifyOtp'])->name('otp.verify.submit');


Route::get('/', function () {
    // return view('welcome');
    return Redirect::to('/login');
});

Route::get('/logout', function() {
    abort(404); // Disable GET logout
});

Auth::routes();

Route::middleware('auth')->group(function () {

    Route::get('/home', function () {
        return redirect('/dashboard');
    });

    Route::controller(MenuController::class)->middleware('auth')->group(function () {
        Route::get('/menu', 'index')->name('menu');
        route::post('/menu', 'createMenu')->name('createMenu');
        route::put('/menu/{id}', 'updateMenu')->name('menu.update');
        Route::delete('/menu/{id}', 'destroy')->name('menu.destroy');

        // Menu Header part
        Route::get('/menu-header', 'menuHeaderIndex')->name('menu-header');
        Route::post('/menu-header', 'menuHeaderCreate')->name('menu-header.create');
        Route::put('/menu-header/{id}', 'menuHeaderUpdate')->name('menu-header.update');
        Route::delete('/menu-header/{id}', 'destroyMenuHeader')->name('menu-header.destroy');
    });

    Route::controller(UserController::class)->middleware('auth')->group(function () {

        Route::get('/user', 'userIndex')->name('menu.user');
        Route::post('/user', 'userCreate')->name('menu.user-create');
    });

    Route::controller(StockController::class)->middleware('auth')->group(function(){
        Route::get('/stock', 'index')->name('stock.index');
        Route::post('/stock','StockIn')->name('stock.stockIn');
    });

    // Route::controller(SaleController::class)->middleware('auth')->group(function () {
    //     Route::get('/sales', 'index')->name('sales.index');
    //     Route::post('/sales', 'store')->name('sales.store');
    //     Route::post('/sales/add-item', 'addItem')->name('sales.addItem');
    //     Route::get('/sales/{id}', 'show')->name('sales.show');
    //     Route::delete('/sales/{id}', 'destroy')->name('sales.destroy');
    // });

    // Route::controller(ProductController::class)->middleware('auth')->group(function () {
    //     Route::get('/products', 'index')->name('products.index');
    //     Route::post('/products', 'store')->name('products.store');
    //     Route::put('/products/{id}', 'update')->name('products.update');
    //     Route::delete('/products/{id}', 'destroy')->name('products.destroy');
    // });

    Route::controller(ManageInventoryController::class)->middleware('auth')->group(function () {
        Route::get('/manage-inventory', 'index')->name('inventory.index');
        Route::post('/manage-inventory/item/add', 'addItem')->name('inventory.addItem');
        Route::put('/manage-inventory/item/update/{id}', 'updateItem')->name('inventory.updateItem');
        Route::delete('/manage-inventory/item/delete/{id}', 'deleteItem')->name('inventory.deleteItem');

        Route::post('/manage-inventory/item/verify-password/{id}', 'verifyPassword')->name('inventory.verifyPassword');

        Route::post('/manage-inventory/batch/add', 'addBatch')->name('inventory.addBatch');
        Route::put('/manage-inventory/batch/update/{id}', 'updateBatch')->name('inventory.updateBatch');
        Route::delete('/manage-inventory/batch/delete/{id}', 'deleteBatch')->name('inventory.deleteBatch');

        Route::post('/manage-inventory/supplier/add', 'addSupplier')->name('inventory.addSupplier');
        Route::put('/manage-inventory/supplier/update/{id}', 'updateSupplier')->name('inventory.updateSupplier');
        Route::delete('/manage-inventory/supplier/delete/{id}', 'deleteSupplier')->name('inventory.deleteSupplier');
    });

    Route::controller(ManageProductsController::class)->middleware('auth')->group(function () {
        Route::get('/manage-products', 'index')->name('products.index');

        Route::post('/manage-products/product/add', 'store')->name('products.store');
        Route::put('/manage-products/product/update/{id}', 'update')->name('products.update');
        Route::delete('/manage-products/product/delete/{id}', 'destroy')->name('products.destroy');

        Route::post('/manage-products/requirement/add', 'addRequirement')->name('products.req.add');
        Route::put('/manage-products/requirement/update/{id}', 'updateRequirement')->name('products.req.update');
        Route::delete('/manage-products/requirement/delete/{id}', 'deleteRequirement')->name('products.req.delete');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/sales/create', [SaleController::class, 'index'])->name('sales.create');
        Route::post('/sales/add', [SaleController::class, 'addToSale'])->name('sales.add');
        Route::post('/sales/remove/{index}', [SaleController::class, 'removeFromSale'])->name('sales.remove');
        Route::post('/sales/reset', [SaleController::class, 'resetTransaction'])->name('sales.reset');
        Route::post('/sales/complete', [SaleController::class, 'completeSale'])->name('sales.complete');
        Route::get('/sales/history', [SaleController::class, 'history'])->name('sales.history'); // optional
    });

    Route::controller(SaleHistoryController::class)->middleware('auth')->group(function () {
            Route::get('/sale-history', 'index')->name('sale.history');
            Route::get('/sale-history/export/pdf', 'exportPDF')->name('sales.exportPDF');
            Route::get('/sale-history/export/excel', 'exportExcel')->name('sales.exportExcel');
            Route::get('/sale-history/{id}/details/export/pdf', 'exportSaleDetailsPDF')->name('sale.details.exportPDF');

    });

    Route::get('/product-history', [ProductHistoryController::class, 'index'])->name('product.history');
    Route::get('/product-history', [ManageProductsController::class, 'showHistory'])->name('product.history');
    Route::get('/product-history/{id}', [ManageProductsController::class, 'showHistoryDetails']);

    Route::controller(SupplierController::class)->middleware('auth')->group(function () {
            Route::get('/suppliers', 'index')->name('suppliers.index');
            Route::post('/suppliers/add', 'store')->name('suppliers.store');
            Route::put('/suppliers/update/{id}', 'update')->name('suppliers.update');
            Route::delete('/suppliers/delete/{id}', 'destroy')->name('suppliers.destroy');
    });

    Route::controller(ProfileController::class)->middleware('auth')->group(function () {
            Route::get('/profile', 'index')->name('profile.index');
            Route::post('/profile/update', 'updateProfile')->name('profile.update');
            Route::post('/profile/password', 'updatePassword')->name('profile.password');
            Route::get('/profile/login-history', 'loginHistory')->name('profile.loginHistory');
    });

    Route::controller(SaleHistoryController::class)->middleware('auth')->group(function () {
        Route::get('//sale-history/{id}/receipt', 'index')->name('sale.receipt.pdf');
    });

    Route::controller(DashboardController::class)->middleware('auth')->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
    });

    Route::post('/inventory/check-password', function (Illuminate\Http\Request $request) {
        return response()->json([
            'valid' => \Illuminate\Support\Facades\Hash::check($request->password, auth()->user()->password)
        ]);
    })->name('password.check');

    Route::post('/check-password', function (Request $request) {
        return response()->json([
            'valid' => Hash::check($request->password, auth()->user()->password)
        ]);
    })->name('check.password')->middleware('auth');

    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout.custom');


    // Assuming your inventory routes are protected by middleware (e.g., 'auth')
    Route::middleware(['auth'])->group(function () {

        // --- INVENTORY MANAGEMENT ROUTES ---
        // Route for the main inventory index (already exists, but just for context)
        Route::get('/inventory', [ManageInventoryController::class, 'index'])->name('inventory.index');

        // ** NEW: Manual Deduction Route **
        Route::post('/inventory/batch/deduct', [ManageInventoryController::class, 'deductBatch'])->name('inventory.deductBatch');

        // ** NEW: Inventory History Log Route **
        Route::get('/inventory/history', [ManageInventoryController::class, 'historyLogs'])->name('inventory.history');
        // (Other existing routes like /inventory/addItem, /inventory/addBatch, etc., are here)

        // --- SALES ROUTES ---
        // (Existing routes mo para sa Sales, kung nasaan man sila)
        // E.g., Route::get('/sales', [SaleController::class, 'index'])->name('sales.create');
    });

});
