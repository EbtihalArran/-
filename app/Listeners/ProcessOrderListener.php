<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Events\OrderCreated;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use App\Models\OrderProduct;
use Illuminate\Support\Facades\DB;


class ProcessOrderListener implements ShouldQueue
{
    public function __construct()
    {
        //
    }
    public function handle(OrderCreated $event): void
    {
        //
        $data = $event->data;
        $userId = $event->userId;

        $user = User::find($userId);
        if (!$user) return;

        $cart = Cart::where('user_id', $user->id)
            ->with('products')
            ->first();

        if (!$cart || $cart->products->isEmpty()) return;

        DB::beginTransaction();

        try {

            foreach ($cart->products->groupBy('shop_id') as $shop_id => $items) {

                $order = Order::create([
                    'user_id' => $user->id,
                    'shop_id' => $shop_id,
                    'payment_method' => $data['payment_method'],
                ]);

                $total = 0;

                foreach ($items as $item) {

                    $product = Product::where('id', $item->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$product || $product->quantity < $item->pivot->quantity) {
                        throw new \Exception("Stock error");
                    }

                    $total += $item->pivot->quantity * $item->price;

                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $item->id,
                        'quantity' => $item->pivot->quantity,
                        'price' => $item->price,
                    ]);

                    $product->decrement('quantity', $item->pivot->quantity);
                }

                $order->update(['total' => $total]);

                $order->address()->create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'country' => $data['country'],
                    'city' => $data['city'],
                    'street_address' => $data['street_address'] ?? null,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                ]);
            }

            $cart->products()->detach();
            $cart->delete();

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        
    }
}
