<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderProduct extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'order_id','quantity'];

    protected $hidden = ['updated_at','created_at'];

    protected $table='order_products';



    public function product(){
        return $this->belongsTo(Product::class)
            ;
    }

    public function order(){
        return $this->belongsTo(Order::class);
    }
}
