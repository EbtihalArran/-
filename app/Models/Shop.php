<?php



namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'user_id', 'image', 'description'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'shop_id');
    }


    public function scopeSearch($query, $filters)
    {
        if ($filters['name'] ?? false) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }
    }
}





// namespace App\Models;

// use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Database\Eloquent\Model;

// class Shop extends Model
// {
//     use HasFactory;


//     protected $fillable = [
//         'name',
//         'image_logo',
//         // 'shop_owner',
//     ];


//     // public function owner()
//     // {
//     //     return $this->belongsTo(User::class);
//     // }

//     public function products()
//     {
//         return $this->hasMany(Product::class);
//     }




    
// }
