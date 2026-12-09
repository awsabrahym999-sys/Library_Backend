<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function store(Request $request)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'author' => 'required|string|max:255',
        'stock' => 'required|integer|min:0',
        'category_id' => 'required|integer|exists:categories,id',
        'price' => 'required|numeric|min:0',
        'description' => 'required|string'
    ]);

    $book = Book::create($validated);

    return response()->json([
        'message' => 'Book created successfully',
        'book' => $book
    ], 201);
}
public function index()
{
    $books = Book::with('category')->get();

    return response()->json([
        'books' => $books
    ], 200);
}public function show($id)
{
    $book = Book::with('category')->findOrFail($id);

    return response()->json([
        'book' => $book
    ], 200);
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
        'description' => 'sometimes|required|string'
    ]);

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

    $books = Book::where(
        'title', 'LIKE', '%' . $request->query('title') . '%'
    )->get();

    return response()->json([
        'books' => $books
    ], 200);
}
}
