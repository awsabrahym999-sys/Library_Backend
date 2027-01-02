<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Notifications\NewOrderNotification;

class OrderController extends Controller
{
  public function store(Request $request)
{
    $validated = $request->validate([
        'location' => 'required|string|max:255',

        'books' => 'required|array|min:1',

        'books.*.book_id' => 
            'required|integer|distinct|exists:books,id',

        'books.*.return_date' => 
            'required|date|after:today'
    ]);
    foreach ($validated['books'] as $item) {

    $book = Book::findOrFail($item['book_id']);

    if ($book->stock <= 0) {
        return response()->json([
            'message' => 'Book is not available',
            'book_id' => $book->id
        ], 422);
    }
}


$order = DB::transaction(function () use ($request, $validated) {

    $order = Order::create([
        'user_id' => $request->user()->id,
        'location' => $validated['location']
    ]);

    foreach ($validated['books'] as $item) {

        $order->books()->attach(
            $item['book_id'],
            [
                'return_date' => $item['return_date']
            ]
        );
    }
    $admins = User::where('role', 'admin')->get();

foreach ($admins as $admin) {
    $admin->notify(new NewOrderNotification($order));
}

    return $order;
});

return response()->json([
    'message' => 'Order created successfully',
    'order' => $order->refresh()->load('books')
], 201);
}
public function index(Request $request)
{
    if ($request->user()->role === 'admin') {

        $orders = Order::with('books')->get();

    } else {

        $orders = $request->user()
            ->orders()
            ->with('books')
            ->get();
    }

    return response()->json($orders, 200);
}

public function updateStatus(Request $request, $id)
{
    $request->validate([
        'status' => 'required|in:preparing,sent,received'
    ]);

    $order = DB::transaction(function () use ($request, $id) {

        $query = Order::query();

if ($request->user()->role !== 'admin') {
    $query->where('user_id', $request->user()->id);
}

$order = $query->lockForUpdate()->findOrFail($id);


if ($request->user()->role !== 'admin'
    && $request->status !== 'received') {

    abort(403, 'You can only confirm receiving your order');
}
        if ($order->status === $request->status) {
            return $order->load('books');
        }

        if ($order->status === 'preparing'
            && $request->status === 'sent') {

            $books = Book::whereIn(
                'id', $order->books()->pluck('books.id')
            )->orderBy('id')->lockForUpdate()->get();

            foreach ($books as $book) {

                if ($book->stock <= 0) {
                    abort(422, 'Book is not available');
                }

                $book->decrement('stock');
            }
            $order->sent_at=now();

        } elseif ($order->status === 'sent'
            && $request->status === 'received') {

            // No stock changes

        } else {
            abort(422, 'Invalid status transition');
        }

        $order->status = $request->status;
        $order->save();

        return $order->load('books');
    });

    return response()->json($order, 200);
}
public function updatePaymentStatus(Request $request, $id)
{
    $request->validate([
        'payment_status' => 'required|in:unpaid,paid'
    ]);

    $order = Order::findOrFail($id);

    $order->payment_status = $request->payment_status;

    $order->save();

    return response()->json([
        'message' => 'Payment status updated successfully',
        'order' => $order
    ], 200);
}
public function returnBook(Request $request, $id, $bookId)
{
  

return DB::transaction(function () use ($request, $id, $bookId) {
        $order = Order::where('id', $id)
            ->lockForUpdate()
            ->firstOrFail();



            if ($request->user()->role !== 'admin'
    && (int) $order->user_id !== (int) $request->user()->id) {

    abort(403, 'You can only return your own books');
}

        if ($order->status !== 'received') {
            abort(422, 'Order must be received first');
        }

        $item = DB::table('order_items')
            ->where('order_id', $id)
            ->where('book_id', $bookId)
            ->lockForUpdate()
            ->first();

        if (!$item) {
            abort(404, 'Book not found in this order');
        }

        if ($item->returned_at !== null) {
            abort(409, 'Book already returned');
        }

        $book = Book::where('id', $bookId)
            ->lockForUpdate()
            ->firstOrFail();

        DB::table('order_items')
            ->where('order_id', $id)
            ->where('book_id', $bookId)
            ->update([
                'returned_at' => now()
            ]);

        $book->increment('stock');

        return response()->json([
            'message' => 'Book returned successfully',
            'stock' => $book->stock
        ], 200);
    });
}
}
