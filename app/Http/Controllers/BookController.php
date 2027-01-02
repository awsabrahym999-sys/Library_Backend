<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
        public function store(Request $request)
{
    $validated = $request->validate([
        'title' => 'nullable|required_without:title_ar|string|max:255',
        'author' => 'required|string|max:255',
        'stock' => 'required|integer|min:0',
        'category_id' => 'required|integer|exists:categories,id',
        'price' => 'required|numeric|min:0',
        'description' => 'nullable|required_without:description_ar|string',

        'title_ar' => 'nullable|required_with:title_en|string|max:255',
        'title_en' => 'nullable|required_with:title_ar|string|max:255',

        'description_ar' => 'nullable|required_with:description_en|string',
        'description_en' => 'nullable|required_with:description_ar|string',
    ]);

    $validated['title'] = $validated['title_ar']
        ?? $validated['title'];

    $validated['description'] = $validated['description_ar']
        ?? $validated['description'];

    $book = Book::create($validated);

    return response()->json([
        'message' => 'Book created successfully',
        'book' => $book
    ], 201);
}
    

public function update(Request $request, $id)
{
    $book = Book::findOrFail($id);

    $validated = $request->validate([
        'title' => 'sometimes|required|string|max:255',
        'author' => 'sometimes|required|string|max:255',
        'stock' => 'sometimes|required|integer|min:0',
        'category_id' => 'sometimes|required|integer|exists:categories,id',
        'price' => 'sometimes|required|numeric|min:0',
        'description' => 'sometimes|required|string',
        'title_ar' => 'sometimes|required|string|max:255',
'title_en' => 'sometimes|required|string|max:255',
'description_ar' => 'sometimes|required|string',
'description_en' => 'sometimes|required|string',
    ]);

if (isset($validated['title_ar'])) {
    $validated['title'] = $validated['title_ar'];
}

if (isset($validated['description_ar'])) {
    $validated['description'] = $validated['description_ar'];
}
      

    $book->update($validated);

    return response()->json([
        'message' => 'Book updated successfully',
        'book' => $book
    ], 200);
}
public function destroy($id)
{
    $book = Book::findOrFail($id);

    // TODO: Check active borrowings

    $book->delete();

    return response()->json([
        'message' => 'Book deleted successfully'
    ], 200);
}


public function search(Request $request)
{
    $request->validate([
        'title' => 'required|string|max:255'
    ]);

    $title = $request->query('title');

    $books = Book::where('title', 'LIKE', '%' . $title . '%')
        ->orWhere('title_ar', 'LIKE', '%' . $title . '%')
        ->orWhere('title_en', 'LIKE', '%' . $title . '%')
        ->get();

    return response()->json([
        'books' => $books
    ], 200);
}
public function index()
{
    $books = Book::all();

    return response()->json($books, 200);
}
public function show($id)
{
    $book = Book::findOrFail($id);

    return response()->json($book, 200);
}
}

