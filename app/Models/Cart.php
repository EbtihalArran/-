<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = ['user_id'];

  public function user()
{
 return $this->belongsTo(User::class);
 }

    public function products()
{
    return $this->belongsToMany(Product::class, 'cart_products')
        ->withPivot('quantity');
} 
public static function booted()
{
    static::addGlobalScope('user_id', function ($query) {
        if (auth()->check()) {
            $query->where('user_id', auth()->id());
        }
    });
}
}
