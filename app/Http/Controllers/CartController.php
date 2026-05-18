<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;

use App\Models\CartProduct;
use Exception;
use http\Env\Response;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * Display all products in the user's cart.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllProductsInMyCart(Request $request)
    {
        try {
            $user = $request->user();

            $cart = Cart::where('user_id', $user->id)->first();

            if (!$cart) {
                return response()->json(['success' => false, 'message' => 'You don\'t any products in your cart'], 404);
            }

            $products = $cart->products;

            return response()->json(['success' => true, 'products' => $products]
                , 200);

        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Something went wrong.'
                , 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Add a product to the user's cart.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
   /* public function AddToCart(Request $request)
    {



        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => 'numeric|integer|min:1',
            ]);


            //الطريقة الاولى بدون قفل

            $user = $request->user();

            $cart = Cart::firstOrCreate(['user_id' => $user->id]);


            $product = Product::findOrFail($request->product_id);

            if($request->quantity > $product->quantity ){

                return response()->json(['message' => 'Product out of stock'], 404);
            }
             if($request->quantity == 0){

                 $this->deleteCart($request->product_id);

             }

            $cartProduct = CartProduct::where(['product_id' => $request->product_id, 'cart_id' => $cart->id])->first();

            if ($cartProduct ) {

                $cartProduct->quantity = $request->quantity;
                $cartProduct->save();
            } else {
                $cartProduct = CartProduct::create([
                    'cart_id' => $cart->id,
                    'quantity' => $request->quantity,
                    'product_id' => $request->product_id,
                ]);
            }

            // Add the product to the cart


            return response()->json([
                'status' => 'success',
                'message' => 'Product added to your cart successfully.',
                'data' => $cartProduct,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'failed', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            return response()->json(['status' => 'failed', 'message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }
        */
    
// طريقة القفل
/*public function AddToCart(Request $request)
{
    try {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'numeric|integer|min:1',
        ]);

        $user = $request->user();

        return DB::transaction(function () use ($request, $user) {

            // 🔒 قفل المنتج
            $product = Product::where('id', $request->product_id)
                              ->lockForUpdate()
                              ->first();

            if (!$product) {
                return response()->json(['message' => 'Product not found'], 404);
            }

            // تحقق من المخزون بعد القفل
            if ($request->quantity > $product->quantity) {
                return response()->json(['message' => 'Product out of stock'], 400);
            }

            // إنشاء السلة
            $cart = Cart::firstOrCreate(['user_id' => $user->id]);

            $cartProduct = CartProduct::where([
                'product_id' => $request->product_id,
                'cart_id' => $cart->id
            ])->first();

            if ($cartProduct) {
                $cartProduct->quantity = $request->quantity;
                $cartProduct->save();
            } else {
                $cartProduct = CartProduct::create([
                    'cart_id' => $cart->id,
                    'quantity' => $request->quantity,
                    'product_id' => $request->product_id,
                ]);
            }

            // (اختياري) تحديث المخزون مباشرة
            $product->quantity -= $request->quantity;
            $product->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Product added successfully',
                'data' => $cartProduct,
            ], 200);
        });

    } catch (Exception $e) {
        return response()->json([
            'status' => 'failed',
            'message' => 'Something went wrong.',
            'error' => $e->getMessage()
        ], 500);
    }
}*/
public function AddToCart(Request $request)
{
    try {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {

            $user = $request->user();

            $cart = Cart::firstOrCreate([
                'user_id' => $user->id
            ]);


            //  فقط تحقق من وجود المنتج (اختياري)
            $product = Product::find($request->product_id);

            if (!$product) {
                return response()->json([
                    'status' => 'failed',
                    'message' => 'Product not found'
                ], 404);
            }

            //  التعامل مع cart_products (بدون stock manipulation)
            $cartProduct = CartProduct::where([
                'product_id' => $request->product_id,
                'cart_id' => $cart->id
            ])->first();

            if ($cartProduct) {
                // زيادة الكمية
                $cartProduct->quantity += $request->quantity;
                $cartProduct->save();
            } else {
                $cartProduct = CartProduct::create([
                    'cart_id' => $cart->id,
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Product added to cart successfully.',
                'data' => $cartProduct,
            ], 200);
        });

    } catch (ValidationException $e) {
        return response()->json([
            'status' => 'failed',
            'message' => 'Validation failed.',
            'errors' => $e->errors()
        ], 422);

    } catch (Exception $e) {
        return response()->json([
            'status' => 'failed',
            'message' => 'Something went wrong.',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Remove a product from the user's cart.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function RemoveFromCart(Request $request, $productId)
    {

        try {

            $user = $request->user();

            $cart = Cart::where('user_id', $user->id)->first();


            if (!$cart) {
                return response()->json(['status' => 'failed', 'message' => 'Cart not found'], 404);
            }

            $cartProduct = CartProduct::where([
                'cart_id' => $cart->id,
                'product_id' => $productId,
            ])->first();

            if (!$cartProduct) {
                return response()->json(['succeess' => false, 'message' => 'Product not found in the cart'], 404);
            }

            $cartProduct->delete();

            return response()->json(['succeess' => true, 'message' => 'Product removed from your cart successfully.'], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['succeess' => false, 'message' => 'Cart or product not found.'], 404);
        } catch (Exception $e) {
            return response()->json(['succeess' => false, 'message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the entire cart for the user.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteCart(Request $request)
    {







        try {
            $user = $request->user();

            $cart = Cart::where('user_id', $user->id)->first();

            if (!$cart) {
                return response()->json(['status' => 'failed', 'message' => 'Cart not found'], 404);
            }

            $cart->products()->detach();

            $cart->delete();

            return response()->json(['status' => 'success', 'message' => 'Cart deleted successfully.'], 200);
        } catch (Exception $e) {
            return response()->json(['status' => 'failed', 'message' => 'Something went wrong.', 'error' => $e->getMessage()], 500);
        }
    }
}


