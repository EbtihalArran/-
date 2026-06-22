<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductValidate\StoreProductRequest;
use App\Http\Requests\ProductValidate\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;



class ProductsController extends Controller
{
    protected function uploadImage(Request $request)
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('products', 'public');
        return asset('storage/' . $path);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'shop_id' => 'required|exists:shops,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);




        $image_path = $this->uploadImage($request);

        $user = $request->user();



        $product = Product::create([
            'name' => $request->name,
            'brand_id' => $request->brand_id,
            'category_id' =>$request->category_id,
            'shop_id' => $user->shop->id,
            'description' => $request->description,
            'quantity'=>$request->quantity ,
            'image' => $image_path,
            'user_id' => $request->user()->id,
            'price'=>$request->price
        ]);

        return response()->json([
            'message' => 'product created successfully',
            'shop' => $product,
        ], 201);
    }

    public function addProduct(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:1000',
        'price' => 'required|numeric|min:0',
        'quantity' => 'required|integer|min:1',
        'category_id' => 'required|exists:categories,id',
        'brand_id' => 'required|exists:brands,id',
        'shop_id' => 'required|exists:shops,id',
        'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    ]);

    $image_path = $this->uploadImage($request);

    $user = $request->user();

    $product = Product::create([
        'name' => $request->name,
        'brand_id' => $request->brand_id,
        'category_id' => $request->category_id,
        'shop_id' => $user->shop->id,
        'description' => $request->description,
        'quantity' => $request->quantity,
        'image' => $image_path,
        'user_id' => $user->id,
        'price' => $request->price
    ]);

    return response()->json([
        'message' => 'product added successfully',
        'product' => $product,
    ], 201);
}
}
