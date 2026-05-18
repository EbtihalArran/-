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

  /*  public function store(Request $request)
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
    Log::info("TEST WORKING 🔥");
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

  /* // هوت لما استخدمنا الQueue  للطلب التاني 

    ProcessOrderJob::dispatch(
        $validated,
        $user->id
    );
   */






  /*  
//   هون لما استخدمتا ال Event للطلب التالت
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
    {// Fetch the order along with its products and ensure it belongs to the authenticated user
        $order = Order::where([
            'id' => $orderId,
            'user_id' => $request->user()->id,
        ])->with('products')->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found or you do not have permission to update it.'], 404);
        }

        // Check if the order was created more than an hour ago
        $orderCreatedAt = Carbon::parse($order->created_at);
        $currentTime = Carbon::now();

        if ($orderCreatedAt->diffInMinutes($currentTime) >= 60) {
            return response()->json([
                'success' => false,
                'message' => 'You can only update your order one hour after it was created.',
            ], 403);
        }

        // Validate incoming data
        $request->validate([
            'products' => 'required|array', // Ensure products is an array
            'products.*.id' => 'required|exists:products,id', // Validate each product id
            'products.*.quantity' => 'required|numeric|min:1', // Validate each product quantity
            'country' => 'nullable|string',
            'city' => 'nullable|string',
            'streetAddress' => 'nullable|string',
            'payment_way' => 'nullable|string|in:cash,credit card',
        ]);
        // return response()->json(['success' => true, 'message' => 'this is route is working!'], 200);

        // Handle location update
        $location = $order->location; // Assuming an Order has a location relationship
        if ($request->filled(['country', 'city', 'streetAddress'])) {

            $location = Location::Create(
                [
                    'country' => $request->country,
                    'city' => $request->city,
                    'street_address' => $request->streetAddress,
                ]
            );
            $order->update(['location_id' => $location->id]);
        }

        // Update products in the order
        $totalPrice = 0;
        $existingProducts = $order->products->keyBy('id'); // Map existing products by ID for easy lookup

        foreach ($request->products as $productData) {

            $productId = $productData['id'];
            $newQuantity = $productData['quantity'];
            // Check if the product exists in the order
            if ($existingProducts->has($productId)) {
                $existingProduct = $existingProducts[$productId];
                $currentQuantity = $existingProduct->pivot->quantity;

                // If the quantity has changed, update it
                if ($currentQuantity != $newQuantity) {
                    $productModel = Product::findOrFail($productId);
                    $totalQuantity = $productModel->quantity + $currentQuantity;

                    if (!($totalQuantity >= $newQuantity)) {
                        return response()->json([
                            'status' => 'failed',
                            'message' => 'Insufficient stock for product: ' . $productModel->name,
                        ], 400);
                    }

                    // Adjust stock (return previous quantity to stock, then subtract new quantity)
                    $productModel->update([
                        'quantity' => $totalQuantity - $newQuantity,
                    ]);

                    // Update the pivot table
                    $order->products()->updateExistingPivot($productId, ['quantity' => $newQuantity]);
                }

                // Update total price
                $totalPrice += $existingProduct->price * $newQuantity;
            } else {
                // If the product is new, attach it
                $productModel = Product::findOrFail($productId);

                // Check stock availability
                if ($productModel->quantity < $newQuantity) {
                    return response()->json([
                        'status' => 'failed',
                        'message' => 'Insufficient stock for product: ' . $productModel->name,
                    ], 400);
                }

                // Deduct stock
                $productModel->update([
                    'quantity' => $productModel->quantity - $newQuantity,
                ]);

                // Attach the new product to the order
                $order->products()->attach($productId, ['quantity' => $newQuantity]);

                // Update total price
                $totalPrice += $productModel->price * $newQuantity;
            }
        }

        // Remove products from the order if they are no longer in the updated list
        $updatedProductIds = collect($request->products)->pluck('id')->toArray();
        $productsToRemove = $existingProducts->keys()->diff($updatedProductIds);

        foreach ($productsToRemove as $productId) {
            $productModel = Product::findOrFail($productId);
            $removedQuantity = $existingProducts[$productId]->pivot->quantity;

            // Return stock to the product
            $productModel->update([
                'quantity' => $productModel->quantity + $removedQuantity,
            ]);

            // Detach the product from the order
            $order->products()->detach($productId);
        }

        // Update the total price of the order
        $order->update(['total_price' => $totalPrice,'payment_way' => $request->payment_way]);

        return response()->json([
            'status' => 'success',
            'message' => 'Order updated successfully.',
            'order' => $order->load('products'),
        ]);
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
