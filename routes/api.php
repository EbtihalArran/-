<?php

use App\Http\Controllers\admin\BrandsController;
use App\Http\Controllers\admin\CategoriesController;
use App\Http\Controllers\admin\ShopsController;
use App\Http\Controllers\admin\ProductsController;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditCardController;
use App\Http\Controllers\FavoriteListController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RoleRequestController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ProfileController;
use App\Models\CreditCard;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::middleware('guest:sanctum')->group(function () {

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

});

    Route::middleware('auth:sanctum')->group(function () {


    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/getMe', [ProfileController::class, 'getMe']);
    Route::post('/editProfile', [ProfileController::class, 'editProfile']);


    Route::get('/shops', [ShopController::class, 'index']);
    Route::get('/shops/{id}', [ShopController::class, 'show']);
    Route::post('/shops', [ShopController::class, 'store']);


    // Additional routes for products within a shop
   // Route::get('/products', [ProductController::class, 'getAllProducts']);
    Route::get('shops/{shopId}/products', [ProductController::class, 'getProductInSpecificShop']);
    //// الطلب السادس 
    Route::get('shops/{shopId}/products/{productId}', [ProductController::class, 'show']);
    //// الطلب السابع
    Route::put('shops/{shopId}/products/{productId}',[ProductController::class, 'edite']);
    Route::post('/products/add', [ProductController::class, 'addProduct']);    //
    Route::post('/shops/{shopId}/products',[ProductsController::class, 'store']);  


    Route::get('/category', [CategoryController::class, 'index']);
    Route::get('/category/{id}', [CategoryController::class, 'show']);
    Route::post('/category', [CategoriesController::class, 'store']);




    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/{id}', [BrandController::class, 'show']);
    Route::post('/brands', [BrandController::class, 'store']);



       // Route::post('/order', [OrderController::class, 'store']);
       Route::middleware('auth:sanctum')->post('/order', [OrderController::class, 'store']);
       Route::get('/order/myOrder', [OrderController::class, 'getUserOrders']);


       // Route::post('/order/myOrders/edite/{orderId}', [OrderController::class, 'update']);
       //روت الطلب الثامن
        Route::put('/order/myOrders/update/{orderId}', [OrderController::class, 'update']);
        Route::delete('/order/myOrders/{orderId}', [OrderController::class, 'destroy']);


        // this is for cart

        Route::get('/cart', [CartController::class, 'getAllProductsInMyCart']);
        Route::post('/cart/addToCart', [CartController::class, 'AddToCart']);
        Route::delete('/cart/removeFromCart/{product_id}', [CartController::class, 'RemoveFromCart'])
        ;
        //Route::delete('/cart/deleteCart', [CartController::class, 'deleteCart']);
        Route::post('/cart/add', [CartController::class, 'addToCart'])->middleware('auth:sanctum');
    });

    Route::get('/products', [ProductController::class, 'getAllProducts']);
    Route::get('/products/{productId}', [ProductController::class, 'show']);

