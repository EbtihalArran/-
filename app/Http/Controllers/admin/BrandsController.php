<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandsController extends Controller
{

    protected function uploadImage(Request $request)
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('Brands', 'public');
        return asset('storage/' . $path);
    }

  

    public function store(Request $request)
    {

        $request->validate( [
            'name' => 'required|string|max:255|unique:brands,name',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // Adjust mime types and max size as needed
            'description' => 'nullable|string|max:5000',
        ]);


        $data = $request->except('image');

        $data['image'] = $this->Uploadimage($request);

        Brand::create($data);

        return response()->json(
            [
                'message' => 'Brand created successfully',
            ],
            200
        );
    }


}
