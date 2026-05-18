<?php






namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','shop_id' ,'total',
        'payment_status','payment_way'
        ,'status'];



/*
* Relationship to the User who placed the order.
*/
    public function user()
    {
        return $this->belongsTo(User::class);
    }

/*
* Relationship to the products in the order.
*/
    public function products()
    {
        return $this->belongsToMany(Product::class, 'order_products')
            ->withPivot('quantity','price') ;
    }

    public function store(){
        return $this->belongsTo(Shop::class);
    }

    /**
     * Relationship to the location associated with the order.
     */
    public function address(){

        return $this->hasOne(OrderAddress::class);
    }

}
