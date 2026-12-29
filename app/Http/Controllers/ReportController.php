<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use ApiResponseTrait;

    public function ordersReport(Request $request)
    {
        $validated = $request->validate([
            'from_date' => ['required','date'],
            'to_date' => ['required','date','after_or_equal:from_date'],
        ]);

        $from = $validated['from_date'] . ' 00:00:00';
        $to = $validated['to_date'] . ' 23:59:59';

        $totalOrders = DB::table('orders')
        ->whereBetween('created_at',[$from,$to])
        ->count();

        $byStatus = DB::table('orders')
        ->select('status',DB::raw('COUNT(*) as count'))
        ->whereBetween('created_at',[$from,$to])
        ->groupBy('status')
        ->get();

        return $this->successResponse([
            'from_date' =>$validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_orders' => $totalOrders,
            'by_status' => $byStatus,
        ], 'Orders report generated successfully');
    }

    public function borrowedBooksReport(Request $request)
    {
        $validated = $request->validate([
            'from_date' => ['required','date'],
            'to_date' => ['required','date','after_or_equal:from_date'],
        ]);
        $from = $validated['from_date'] . ' 00:00:00';
        $to = $validated['to_date'] . ' 23:59:59';

        $totalBorrowedBooks = DB::table('order_items')
        ->join('orders','order_items.order_id', '=', 'orders.id')
        ->whereBetween('orders.created_at',[$from, $to])
        ->sum('order_items.quantity');

        $topBooks = DB::table('order_items')
        ->join('orders','order_items.order_id', '=', 'orders.id')
        ->join('books','order_items.book_id', '=', 'books.id')
        ->select('books.id', 'books.title', DB::raw('SUM(order_items.quantity) as total_borrowed'))
        ->whereBetween('orders.created_at', [$from,$to])
        ->groupBy('books.id','books.title')
        ->orderByDesc('total_borrowed')
        ->limit(5)
        ->get();

        return $this->successResponse([
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'total_borrowed_books' =>(int) $totalBorrowedBooks,
            'top_borrowed_books' => $topBooks,
        ], 'Borrowed books report generated successfully');
    }
}
