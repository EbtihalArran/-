<?php


namespace App\Http\Controllers;

use App\Jobs\ProcessOrderJob;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use Carbon\Carbon;
use http\Env\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Events\OrderCreated;
use App\Jobs\ProcessDailySalesJob;
use Illuminate\Support\Facades\Log;
use Exception;

class OrderController extends Controller
{



    public function getUserOrders(Request $request)
    {
        $user=Auth::user();


        if (!$user->orders) {
            return response()->json(['success' => false, 'message' => 'You don\'t have any orders.'], 404);
        }
        $allOrders=$user->orders->load('products:id,name');



        return response()->json(['success' => true, 'data' => $allOrders], 200);
    }

  /*  //هي دالة الستور قبل التعديل 
   public function store(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:25|min:3',
            'last_name' => 'required|string|max:25|min:3',
            'country' => 'required|string|max:20|min:3',
            'city' => 'required|string|max:15|min:3',
            'street_address' => 'nullable|string|max:25',
            'email' => 'required|string|email|max:50',
            'phone' => 'required|string|digits:10',
            'payment_method'=>'string|required'

            ]);

        $user = Auth::user();
        $cart = $user->cart;
        $items = $cart->products;

        // تجميع المنتجات بناءً على معرف المتجر
        $groupedItems = $items->groupBy('shop_id');

        DB::beginTransaction();

        try {
            foreach ($groupedItems as $shop_id => $cart_items) {

                $order = Order::create([
                    'user_id' => $user->id,
                    'shop_id' => $shop_id,
                    'payment_method' => 'cod',
                ]);

                $total_price = 0;

                foreach ($cart_items as $item) {
                    $total_price += $item->pivot->quantity * $item->price;

                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $item->id,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                    ]);

                    $product = Product::find($item->id);
                    $product->decrement('quantity', $item->pivot->quantity);
                }

                $order->update(['total' => $total_price]);

                $order->address()->create([
                    'first_name' => $request->post('first_name'),
                    'last_name' => $request->post('last_name'),
                    'country' => $request->post('country'),
                    'city' => $request->post('city'),
                    'street_address' => $request->post('street_address'),
                    'email' => $request->post('email'),
                    'phone' => $request->post('phone'),
                ]);
            }

            // إفراغ السلة بعد إنشاء الطلب
            $cart->products()->detach();
            $cart->delete();

            DB::commit();
        } catch (\Exception $exception) {
            DB::rollBack();
            throw $exception; // عرض رسالة الخطأ
        }

        return response()->json(['success' => true], 200);
    }
*/
public function store(Request $request)
{
    $user = Auth::user();
    Log::info("TEST WORKING ");
    Log::info("Server: " . gethostname());
    if (!$user) {
        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $validated = $request->validate([
        'first_name' => 'required|string|max:25|min:3',
        'last_name' => 'required|string|max:25|min:3',
        'country' => 'required|string|max:20|min:3',
        'city' => 'required|string|max:15|min:3',
        'street_address' => 'nullable|string|max:25',
        'email' => 'required|string|email|max:50',
        'phone' => 'required|string|digits:10',
        'payment_method' => 'required|string'
    ]);
    
  // هوت لما استخدمنا الQueue  للطلب التاني 
  /*
   // هوت لما استخدمنا الQueue  للطلب التاني 

    ProcessOrderJob::dispatch(
        $validated,
        $user->id
    );
   */

 //   هون لما استخدمتا ال Event للطلب التالت
 /* 
    event(new OrderCreated(
    $request->all(),
    Auth::id()
   ));

    return response()->json([
        'success' => true,
        'message' => 'Order is being processed'
    ]);
    */



// حل الطلب الرابع

  Order::create([
    'user_id' => $user->id,
    'shop_id' => 1,
    'payment_method' => 'cash',
    'total' => 100
]);
    ProcessDailySalesJob::dispatch();



}



public function update(Request $request, $orderId)
{
    $request->validate([
        'products' => 'required|array',
        'products.*.id' => 'required|exists:products,id',
        'products.*.quantity' => 'required|numeric|min:1',
        'country' => 'nullable|string',
        'city' => 'nullable|string',
        'streetAddress' => 'nullable|string',
        'payment_method' => 'nullable|string|in:cash,credit card',
    ]);

    try {

        DB::transaction(function () use ($request, $orderId) {

            $order = Order::where([
                'id' => $orderId,
                'user_id' => $request->user()->id,
            ])
            ->with('products')
            ->lockForUpdate()
            ->first();
            
            if (!$order) {
                throw new Exception(
                    'Order not found or you do not have permission to update it.'
                );
            }

            // تعطيل شرط الساعة أثناء التطوير المحلي فقط
            if (!app()->isLocal()) {

                $orderCreatedAt = Carbon::parse($order->created_at);
                $currentTime = Carbon::now();

                if ($orderCreatedAt->diffInMinutes($currentTime) >= 60) {
                    throw new Exception(
                        'You can only update your order one hour after it was created.'
                    );
                }
            }

            if ($request->filled(['country', 'city', 'streetAddress'])) {

                $location = Location::create([
                    'country' => $request->country,
                    'city' => $request->city,
                    'street_address' => $request->streetAddress,
                ]);

                $order->update([
                    'location_id' => $location->id
                ]);
            }

            $totalPrice = 0;

            $existingProducts = $order->products->keyBy('id');

            foreach ($request->products as $productData) {

                $productId = $productData['id'];
                $newQuantity = $productData['quantity'];

                if ($existingProducts->has($productId)) {

                    $existingProduct = $existingProducts[$productId];
                    $currentQuantity = $existingProduct->pivot->quantity;

                    if ($currentQuantity != $newQuantity) {

                        $productModel = Product::where('id', $productId)
                            ->lockForUpdate()
                            ->firstOrFail();
                            Log::info('BEFORE SLEEP', [
                             'product_id' => $productId,
                             'time' => now()->format('H:i:s')
                                 ]);
                            sleep(10);
                            Log::info('AFTER SLEEP', [
                            'product_id' => $productId,
                            'time' => now()->format('H:i:s')
                            ]);
                        $totalQuantity =
                            $productModel->quantity + $currentQuantity;

                        if ($totalQuantity < $newQuantity) {
                            throw new Exception(
                                'Insufficient stock for product: ' .
                                $productModel->name
                            );
                        }

                        $productModel->update([
                            'quantity' =>
                                $totalQuantity - $newQuantity,
                        ]);

                        $order->products()->updateExistingPivot(
                            $productId,
                            [
                                'quantity' => $newQuantity
                            ]
                        );
                    }

                    $totalPrice +=
                        $existingProduct->price * $newQuantity;

                } else {

                    $productModel = Product::where('id', $productId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($productModel->quantity < $newQuantity) {
                        throw new Exception(
                            'Insufficient stock for product: ' .
                            $productModel->name
                        );
                    }

                    $productModel->update([
                        'quantity' =>
                            $productModel->quantity - $newQuantity,
                    ]);

                    $order->products()->attach(
                        $productId,
                        [
                            'quantity' => $newQuantity
                        ]
                    );

                    $totalPrice +=
                        $productModel->price * $newQuantity;
                }
            }

            $updatedProductIds = collect($request->products)
                ->pluck('id')
                ->toArray();

            $productsToRemove = $existingProducts
                ->keys()
                ->diff($updatedProductIds);

            foreach ($productsToRemove as $productId) {

                $productModel = Product::where('id', $productId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $removedQuantity =
                    $existingProducts[$productId]
                        ->pivot
                        ->quantity;

                $productModel->update([
                    'quantity' =>
                        $productModel->quantity + $removedQuantity,
                ]);

                $order->products()->detach($productId);
            }

            $order->update([
                'total' => $totalPrice,
                'payment_method' => $request->payment_method,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Order updated successfully.',
            'order' => Order::with('products')
                ->find($orderId),
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'status' => 'failed',
            'message' => $e->getMessage(),
        ], 500);
    }
}

    public function destroy(Request $request, $orderId)
    {
        // Find the order and ensure it belongs to the authenticated user
        $order = Order::where([
            'id' => $orderId,
            'user_id' => $request->user()->id,
        ])->with('products')->first();

        if (!$order) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Order not found or you do not have permission to delete it.',
            ], 404);
        }


        $orderCreatedAt = Carbon::parse($order->created_at);
        $currentTime = Carbon::now();

        if ($orderCreatedAt->diffInMinutes($currentTime) >= 60) {
            return response()->json([
                'status' => 'failed',
                'message' => 'You can only delete your order one hour after it was created.',
            ], 403);
        }

        // Restore stock for all products in the order
        foreach ($order->products as $product) {
            $productModel = Product::find($product->id);

            if ($productModel) {
                $restoredQuantity = $product->pivot->quantity;
                $productModel->update([
                    'quantity' => $productModel->quantity + $restoredQuantity,
                ]);
            }
        }

        // Detach all products from the order
        $order->products()->detach();

        // Delete the order
        $order->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Order deleted successfully.',
        ]);
    }
}
