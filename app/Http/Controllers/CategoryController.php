<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
  public function store(Request $request)
{
    $category = $request->validate([
        'name' => 'required|string|max:255|unique:categories,name'
    ]);

    $category = Category::create($category);

    return response()->json([
        'message' => 'Category created successfully',
        'category' => $category
    ], 201);
}public function index(){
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

    $request->validate([
        'name' => 'required|string|max:255|unique:categories,name,' . $id
    ]);

    $category->update([
        'name' => $request->name
    ]);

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

    $categories = Category::where(
        'name', 'LIKE', '%' . $request->query('name') . '%'
    )->get();

    return response()->json([
        'categories' => $categories
    ], 200);
}
}









