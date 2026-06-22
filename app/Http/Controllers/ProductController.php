<?php
namespace App\Http\Controllers;

use App\Http\Requests\Product\CreateProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Cart;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Display a listing of the products for a shop.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    
    public function getAllProducts(Request $request){
        try {
        $products = Product::with(['category', 'brand'])
        ->Search($request->query())
        ->paginate(5); 
        return response()->json([
           'success' => true,
            'data' => $products
        ]);
    } catch (Exception $e) {
        return response()->json([
           'success' => false,
           'message' => 'Failed to fetch the products.',
            'error' => $e->getMessage()
        ], 500);
    
}
}




public function getProductInSpecificShop(Request $request,$ShopId){
    try {

        $products = Shop::
        find($ShopId)->products()
        ->Search($request->query())
        ->paginate(5); // Eager load relations

        return response()->json([
           'success' => true,
            'data' => $products->load(['category','brand'])
        ]);
    } catch (Exception $e) {
        return response()->json([
           'success' => false,
           'message' => 'Failed to fetch the products.',
            'error' => $e->getMessage()
        ], 500);
    
}
}


public function addToCart(Request $request)
{
    try {

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1'
        ]);

        $user = $request->user();

        $cartItem = Cart::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($cartItem) {
            $cartItem->quantity += $request->quantity;
            $cartItem->save();
        } else {
            $cartItem = Cart::create([
                'user_id' => $user->id,
                'product_id' => $request->product_id,
                'quantity' => $request->quantity
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart',
            'data' => $cartItem
        ]);

    } catch (Exception $e) {

        return response()->json([
            'error' => 'Failed to add to cart',
            'message' => $e->getMessage()
        ], 500);
    }
}


    /**
     * Store a newly created product for a shop.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int $shopId
     * @return \Illuminate\Http\JsonResponse
     */


   public function addProduct(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:1000',
        'price' => 'required|numeric|min:0',
        'quantity' => 'required|integer|min:1',
        'category_id' => 'required|exists:categories,id',
        'brand_id' => 'required|exists:brands,id',
        'image' => 'nullable',
    ]);

    $user = $request->user();

    //  التأكد أن المستخدم لديه متجر
    if (!$user || !$user->shop) {
        return response()->json([
            'message' => 'User must have a shop before adding products'
        ], 403);
    }

    $image_path = null;

    //  إذا تم رفع صورة كملف (form-data)
    if ($request->hasFile('image')) {
        $image_path = $this->uploadImage($request);
    }

    //  إذا تم إرسال رابط صورة (JSON)
    elseif (filter_var($request->image, FILTER_VALIDATE_URL)) {
        $image_path = $request->image;
    }

    $product = Product::create([
        'name' => $request->name,
        'brand_id' => $request->brand_id,
        'category_id' => $request->category_id,
        'shop_id' => $user->shop->id,
        'description' => $request->description,
        'quantity' => $request->quantity,
        'image' => $image_path,
        'user_id' => $user->id,
        'price' => $request->price
    ]);

    return response()->json([
        'message' => 'Product added successfully',
        'product' => $product
    ], 201);
}
    public function store(Request $request, $shopId)
{
     dd($request->all());

    try {

        $shop = Shop::find($shopId);

        if (!$shop) {
            return response()->json([
                'error' => 'Shop not found'
            ], 404);
        }

        
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'product_image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // رفع الصورة
        $path = $request->file('product_image')->store('products', 'public');

        $product = Product::create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'quantity' => $request->quantity,
            'category_id' => $request->category_id,
            'brand_id' => $request->brand_id,
            'shop_id' => $shopId,
            'image' => asset('storage/' . $path),
        ]);

        // Redis cache forget 
        Cache::forget("shop_products_$shopId");

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product
        ]);

    } catch (Exception $e) {

        return response()->json([
            'error' => 'Failed to create product',
            'message' => $e->getMessage()
        ], 500);
    }
}
    /**
     * Display the specified product.
     *
     * @param  \App\Models\Product  $product
     * @return \Illuminate\Http\JsonResponse
     * 
     */
    
    
// الطلب السادس
   public function show($productId): JsonResponse
{
    try {

       

    $product = Cache::remember(
    "product_$productId",
    now()->addMinutes(5),
    function () use ($productId) {
    Log::info("CACHE KEY: product_$productId");
    Log::info('DB HIT');
        return Product::with(['category', 'brand'])
            ->find($productId);
    }
    );

        if (!$product) {
            return response()->json([
                'error' => 'Product not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $product,
        ]);

    } catch (Exception $e) {

        return response()->json([
            'error' => 'Failed to fetch product.',
            'message' => $e->getMessage()
        ], 500);

    }
}

    /**
     * Update the specified product in storage.
     *
     * @param  \App\Http\Requests\UpdateProductRequest  $request
     * @param  int $id
     * @return \Illuminate\Http\JsonResponse
     */
    
    ///الطلب السابع تطبيق القفل المتفائل
public function edite(Request $request, $shopId, $productId): JsonResponse{
    try {

        $product = Product::find($productId);
        $shop = Shop::find($shopId);

        if (!$product || !$shop) {
            return response()->json([
                'error' => 'Product or shop not found'
            ], 404);
        }

        if ($request->user()->id !== $shop->user_id) {
            return response()->json([
                'error' => 'Permission denied',
                'shop_id' => $shopId,
                'product_id' => $productId,
                'user_id' => $request->user()->id,
                'shop_owner' => $shop->user_id
            ], 403);
        }
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'product_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'version' => 'required|integer',
        ]);

        $imageUrl = $product->image;

        if ($request->hasFile('product_image')) {

            $relativePath = str_replace(
                asset('storage') . '/',
                '',
                $product->image
            );

            Storage::disk('public')->delete($relativePath);

            $path = $request->file('product_image')
                ->store('products', 'public');

            $imageUrl = asset('storage/' . $path);
        }

        $currentVersion = $request->version;

        $updated = Product::where('id', $productId)
            ->where('version', $currentVersion)
            ->update([
                'name' => $request->name,
                'description' => $request->description,
                'price' => $request->price,
                'quantity' => $request->quantity,
                'image' => $imageUrl,
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'shop_id' => $shopId,

                // زيادة رقم النسخة بعد نجاح التعديل
                'version' => $currentVersion + 1,
            ]);

        if (!$updated) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Product was modified by another user'
            ], 409);
        }

        // حذف الكاش القديم إن وجد
        Cache::forget("product_$productId");

        // جلب البيانات الجديدة بعد التحديث
        $product = Product::with(['category', 'brand'])
            ->find($productId);

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product,
        ]);

    } catch (ValidationException $e) {

    return response()->json([
        'errors' => $e->errors()
    ], 422);

    }catch (Exception $e) {

        return response()->json([
            'error' => 'Failed to update product.',
            'message' => $e->getMessage()
        ], 500);

    }
}
    
    /**
     * Remove the specified product from storage.
     *
     * @param  \App\Models\Product  $product
     * @return \Illuminate\Http\JsonResponse
     */
    
    public function destroy(Request $request, $shopId, $productId)
{
    try {

        $product = Product::find($productId);
        $shop = Shop::find($shopId);

        if (!$product || !$shop) {
            return response()->json(['error' => 'Product or shop not found'], 404);
        }

        // if ($request->user()->id !== $shop->owner || $product->shop_id !== $shopId) {
        if ($request->user()->id !== $shop->owner) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        // Delete associated image
        if ($product->image) {
            $relativePath = str_replace(asset('storage') . '/', '', $product->image);
            Storage::disk('public')->delete($relativePath);
        }

        // Redis Cache:
        // حذف الكاش الخاص بالمنتج حتى لا يبقى لدينا بيانات
        // لمنتج تم حذفه من قاعدة البيانات
        Cache::forget("product_$productId");

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);

    } catch (Exception $e) {

        return response()->json([
            'error' => 'Failed to delete product.',
            'message' => $e->getMessage()
        ], 500);

    }
}
}



