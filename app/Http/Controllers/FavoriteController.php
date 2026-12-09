<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FavoriteController extends Controller
{
     public function store(Request $request)
{
    $request->validate([
        'book_id' => 'required|integer|exists:books,id'
    ]);

    $user = $request->user();

    $user->favorites()->syncWithoutDetaching([
        $request->book_id
    ]);

    return response()->json([
        'message' => 'Book added to favorites'
    ], 200);
}
public function index(Request $request)
{
    $favorites = $request->user()->favorites;

    return response()->json($favorites, 200);
}
public function destroy(Request $request, $book_id)
{
    $deleted = $request->user()
                       ->favorites()
                       ->detach($book_id);

    if ($deleted == 0) {
        return response()->json([
            'message' => 'Book not found in favorites'
        ], 404);
    }

    return response()->json([
        'message' => 'Book removed successfully'
    ], 200);
}
}
