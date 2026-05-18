<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;


    protected $fillable = [
        'phonenumber',
        'password',
        'user_name',
        'email',
        'role'
    ];
    protected $hidden = [
        'created_at', 'updated_at','password',
    ];


    // public function creditCard()
    // {
    //     return $this->hasOne(CreditCard::class,'user_id');
    // }

    public function shop()
    {
        // return $this->hasOne(Shop::class, 'owner');
        return $this->hasOne(Shop::class,'user_id');
    }


    public function orders()
    {
        return $this->hasMany(Order::class,'user_id','id');
    }

  public function cart()
{
    return $this->hasOne(Cart::class,'id');
}
    

    public function profile(){
        return $this->hasOne(Profile::class, 'user_id', 'id')
           ;

    }


}
