<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoriesController extends Controller
{

    protected function uploadImage(Request $request)
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('categories', 'public');
        return $path;
    }

    public function index()
    {
        $request = request();

        $categories = Category::withcount('products as products_count')
            ->Filter($request->query())
            ->paginate();



        return response()->json($categories);
    }


    public function store(Request $request)
    {

        $request->validate(Category::rules(), [
            'name. required' => 'The :attribute field is required.',
            'unique' => 'The :attribute field is already used.',
            'image.min' => 'The :attribute must be a valid image.',
        ]);



        $data = $request->except('image');


        $data['image'] = $this->Uploadimage($request);

        //   return response()->json(['image'=>$data['image']]);

        Category::create($data);

        return response()->json(
            [
                'message' => 'Category created successfully',
            ],
            200
        );
    }


    public function show(Category $category)
    {
        return Response()->json($category);
    }




    public function update(Request $request, $id)
    {

        $request->validate(Category::rules($id));

        $category = Category::findOrFail($id);

        $data = $request->except('image');

        $old_image = $category->image;

        if ($path = $this->Uploadimage($request))
            $data['image'] = $path;

        if ($old_image && $path) {

            Storage::disk('public')->delete($category->image);
        }
        $category->update($data);

        return response()->json([
            'message' => 'Category updated successfully',
        ], 200);
    }


    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        $category->delete();
        return redirect()->route('categories.index')->with('delete', 'deleted');
    }


    public function trash()
    {

        $categories = Category::onlyTrashed()
            ->paginate();


        return response()->json($categories);
    }

    public function restore(Request $request, $id)
    {

        $categoryrestore = Category::onlyTrashed()->findOrFail($id);
        $categoryrestore->restore();

        return  response()->json($categoryrestore);
    }

    public  function forceDelete(Request $request, $id)
    {

        $category = Category::onlyTrashed()->findOrFail($id);
        $image = $category->image;
        $category->forceDelete();


        if ($image) {
            Storage::disk('public')->delete($category->image);
        }


        return  response()->json([
            'message' => 'Category deleted successfully',
        ], 200);
    }


    public function restoreAll()
    {


        $categories = Category::onlyTrashed()->get();


        foreach ($categories as $category) {
            $category->restore();
        }

        return response()->json([
            'message' => 'All records restored successfully'
        ], 200);
    }
}
