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
    Route::post('/shops', [ShopsController::class, 'store']);


    // Additional routes for products within a shop
    Route::get('/products', [ProductController::class, 'getAllProducts']);
    Route::get('shops/{shopId}/products', [ProductController::class, 'getProductInSpecificShop']);
    Route::get('shops/{shopId}/products/{productId}', [ProductController::class, 'show']);

    Route::post('shops/addProduct', [ProductsController::class, 'store']);



    Route::get('/category', [CategoryController::class, 'index']);
    Route::get('/category/{id}', [CategoryController::class, 'show']);
    Route::post('/category', [CategoriesController::class, 'store']);




    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/{id}', [BrandController::class, 'show']);
    Route::post('/brands', [BrandController::class, 'store']);



       // Route::post('/order', [OrderController::class, 'store']);
       Route::middleware('auth:sanctum')->post('/order', [OrderController::class, 'store']);
        Route::get('/order/myOrder', [OrderController::class, 'getUserOrders']);


        Route::post('/order/myOrders/edite/{orderId}', [OrderController::class, 'update']);
        Route::delete('/order/myOrders/{orderId}', [OrderController::class, 'destroy']);


        // this is for cart

        Route::get('/cart', [CartController::class, 'getAllProductsInMyCart']);
        Route::post('/cart/addToCart', [CartController::class, 'AddToCart']);
        Route::delete('/cart/removeFromCart/{product_id}', [CartController::class, 'RemoveFromCart'])
        ;
        Route::delete('/cart/deleteCart', [CartController::class, 'deleteCart']);


























       // });
    // Route::post('shops/addProduct', [ProductsController::class, 'store']);


    // Route::post('/category/edite/{id}', [CategoriesController::class, 'update']);
    // Route::delete('/category/{id}', [CategoriesController::class, 'destroy']);



    // Route::post('/category/edite/{id}', [CategoriesController::class, 'update']);
    // Route::delete('/category/{id}', [CategoriesController::class, 'destroy']);





//    Route::get('/brand', [BrandController::class, 'index']);
//    Route::get('/brand/{id}', [BrandController::class, 'show']);


//    Route::post('/rolerequest', [RoleRequestController::class, 'store']);




//    Route::get('/favoritelist/myfavoritelist', [FavoriteListController::class, 'getAllMyFavoriteProducts']);
//    Route::post('/favoritelist/addtofavoritelist', [FavoriteListController::class, 'AddToMyFavoriteList']);
//    Route::delete('/favoritelist/removefromfavoritelist/{productId}', [FavoriteListController::class, 'RemoveFromMyFavoriteList']);
//    Route::delete('/favoritelist/deletefavoritelist', [FavoriteListController::class, 'deleteMyFavoriteList']);




/*    Route::post('/creditcard/execute_payment', [CreditCardController::class,'executePayment']);
    Route::post('/creditcard/refundmoneytocustomer', [CreditCardController::class,'refundMoneyToCustomer']);*/



    // this is for shop     refundMoneyToCustomer

//     Route::middleware('checkRole:admin,super admin')->group(function () {
//         Route::post('/shops', [ShopController::class, 'store']);
//         Route::delete('/shops/{id}', [ShopController::class, 'destroy']);
//         Route::post('/shops/edite/{id}', [ShopController::class, 'update']);

// //         Route::post('shops/{shopId}/products', [ProductController::class, 'store']);
// //         Route::post('shops/{shopId}/products/edite/{productId}', [ProductController::class, 'edite']);
// //         Route::delete('shops/{shopId}/products/{productId}', [ProductController::class, 'destroy']);


//         Route::post('/brand', [BrandController::class, 'store']);
//         Route::post('/brand/edite/{id}', [BrandController::class, 'update']);
//         Route::delete('/brand/{id}', [BrandController::class, 'destroy']);
//     });
//     Route::middleware('checkRole:admin')->group(function () {

//     Route::post('/shops', [ShopController::class, 'store']);



//     Route::post('shops/{shopId}/products', [ProductController::class, 'store']);
//     Route::post('shops/{shopId}/products/edite/{productId}', [ProductController::class, 'edite']);
//     Route::delete('shops/{shopId}/products/{productId}', [ProductController::class, 'destroy']);


// });

//     Route::middleware('checkRole:super admin')->group(function () {
//         Route::post('/category', [CategoryController::class, 'store']);
//         Route::post('/category/edite/{id}', [CategoryController::class, 'update']);
//         Route::delete('/category/{id}', [CategoryController::class, 'destroy']);
//     });



//     Route::middleware('checkRole:super admin')->group(function () {
//         Route::get('/rolerequest', [RoleRequestController::class, 'index']);
//         Route::get('/rolerequest/{id}', [RoleRequestController::class, 'show']);
//         Route::post('/rolerequest/edite/{id}', [RoleRequestController::class, 'update']);
//     });


    });




// Route::post('/user/editProfile', [ProfileController::class, 'editProfile'])->middleware('auth:sanctum');



// Route::apiResource('orders', OrderController::class);



    // Route::apiResource('/category', CategoryController::class);
    // Route::apiResource('/product', ProductController::class);

    // Route::post('/product/edite/{id}', [ProductController::class, 'edite']);



// Route::apiResource('/brand',BrandController::class)->middleware('auth:sanctum');

// Route::apiResource('/product', ProductController::class);

// Route::post('/product/edite/{id}', [ProductController::class, 'edite']);
