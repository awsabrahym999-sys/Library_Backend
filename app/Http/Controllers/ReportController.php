<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use App\Models\Order;

use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function ordersReport(Request $request)
{
    $request->validate([
        'from' => 'required|date_format:Y-m-d',
        'to' => 'required|date_format:Y-m-d|after_or_equal:from',
    ]);

    $count = Order::whereDate('created_at', '>=', $request->from)
        ->whereDate('created_at', '<=', $request->to)
        ->count();

    return response()->json([
        'from' => $request->from,
        'to' => $request->to,
        'total_orders' => $count
    ], 200);
}
public function booksReport(Request $request)
{
    $request->validate([
        'from' => 'required|date_format:Y-m-d',
        'to' => 'required|date_format:Y-m-d|after_or_equal:from',
    ]);

    $count = DB::table('order_items')
        ->join('orders', 'order_items.order_id', '=', 'orders.id')
        ->whereDate('orders.sent_at', '>=', $request->from)
        ->whereDate('orders.sent_at', '<=', $request->to)
        ->count();

    return response()->json([
        'from' => $request->from,
        'to' => $request->to,
        'total_borrowed_books' => $count
    ], 200);
}
}
