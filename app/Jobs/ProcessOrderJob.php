<?php

namespace App\Jobs;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderProduct;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $data;
    public $userId;

    /**
     * Create a new job instance.
     */
    public function __construct($data, $userId)
    {
        $this->data = $data;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     */
 public function handle(): void
{
    $user = User::find($this->userId);

    if (!$user) {
        return;
    }

    $cart = Cart::where('user_id', $user->id)
        ->with('products')
        ->first();

    if (!$cart) {
        return;
    }

    $items = $cart->products;

    if ($items->isEmpty()) {
        return;
    }

    $groupedItems = $items->groupBy('shop_id');

    DB::beginTransaction();

    try {

        foreach ($groupedItems as $shop_id => $cart_items) {

            $order = Order::create([
                'user_id' => $user->id,
                'shop_id' => $shop_id,
                'payment_method' => $this->data['payment_method'],
            ]);

            $total_price = 0;

            foreach ($cart_items as $item) {

                $product = Product::where('id', $item->id)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \Exception("Product not found");
                }

                if ($product->quantity < $item->pivot->quantity) {
                    throw new \Exception("Insufficient stock for {$product->name}");
                }

                //  خصم الكمية (كان ناقص عندك)
                $product->decrement('quantity', $item->pivot->quantity);

                //  حساب السعر
                $total_price += $item->pivot->quantity * $item->price;

                //  تخزين المنتج داخل الطلب
                OrderProduct::create([
                    'order_id' => $order->id,
                    'product_id' => $item->id,
                    'quantity' => $item->pivot->quantity,
                    'price' => $item->price,
                ]);
            }

            //  تحديث مجموع الطلب
            $order->update([
                'total' => $total_price
            ]);

            // إنشاء العنوان
            $order->address()->create([
                'first_name' => $this->data['first_name'],
                'last_name' => $this->data['last_name'],
                'country' => $this->data['country'],
                'city' => $this->data['city'],
                'street_address' => $this->data['street_address'] ?? null,
                'email' => $this->data['email'],
                'phone' => $this->data['phone'],
            ]);
        }

        //  تنظيف السلة
        $cart->products()->detach();
        $cart->delete();

        DB::commit();

    } catch (\Exception $e) {
        DB::rollBack();

        //  مهم جدًا للتشخيص
       dd($e->getMessage());
        throw $e;
    }
}
}