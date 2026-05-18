<?php

namespace App\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

class Category extends Model
{
    use HasFactory;

     protected $fillable = ['name','image'];


   // protected $fillable = ['name', 'image'];



    public function products()
    {
        return $this->hasMany(Product::class);
        // return $this->hasMany(Product::class,'category_id');
    }

    public function scopeFilter(QueryBuilder $builder , $filter):void{

        if($filter['name'] ?? false){
            $builder->where('categories.name','like',"%{$filter['name']}%");
        }

    }

    public static function rules($id=0){

        return [


            'name'=>["required",'string' ,'min:3','max:50' , "unique:categories,name, $id",

            ],

            'image'=>[
                'image ','max:1024000','dimensions:min_width=100,min_height=100,max_width=1000',]

        ];
    }
}
