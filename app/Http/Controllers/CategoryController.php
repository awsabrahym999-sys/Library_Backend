<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{

    
 public function store(Request $request)
{
    if ($request->filled('name_ar')) {
        $request->merge([
            'name' => $request->name_ar
        ]);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255|unique:categories,name',
        'name_ar' => 'nullable|required_with:name_en|string|max:255|unique:categories,name_ar',
        'name_en' => 'nullable|required_with:name_ar|string|max:255|unique:categories,name_en',
    ]);

    $category = Category::create($validated);

    return response()->json([
        'message' => 'Category created successfully',
        'category' => $category
    ], 201);
}function index(){
    $categories=Category::all();


    return response()->json(['categories'=>
    $categories], 200);
}

  public function show($id)
{
    $category = Category::with(['books' => function ($query) {
        $query->where('stock', '>', 0);
    }])->findOrFail($id);

    return response()->json([
        'category' => $category
    ], 200);
}

public function update(Request $request, $id)
{
    $category = Category::findOrFail($id);

    if ($request->filled('name_ar')) {
        $request->merge([
            'name' => $request->name_ar
        ]);
    }

    $validated = $request->validate([
        'name' => 'sometimes|required|string|max:255|unique:categories,name,' . $category->id,
        'name_ar' => 'sometimes|required|string|max:255|unique:categories,name_ar,' . $category->id,
        'name_en' => 'sometimes|required|string|max:255|unique:categories,name_en,' . $category->id,
    ]);

    $category->update($validated);

    return response()->json([
        'message' => 'Category updated successfully',
        'category' => $category
    ], 200);
}
    public function destroy($id)
{
    $category = Category::findOrFail($id);

    if ($category->books()->exists()) {
        return response()->json([
            'message' => 'Category contains books'
        ], 409);
    }

    $category->delete();

    return response()->json([
        'message' => 'Category deleted successfully'
    ], 200);
}
public function search(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255'
    ]);

    $name = $request->query('name');

    $categories = Category::where('name', 'LIKE', '%' . $name . '%')
        ->orWhere('name_ar', 'LIKE', '%' . $name . '%')
        ->orWhere('name_en', 'LIKE', '%' . $name . '%')
        ->get();

    return response()->json([
        'categories' => $categories
    ], 200);
}
}










