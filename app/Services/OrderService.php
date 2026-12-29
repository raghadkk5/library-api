<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Create an order for a user.
     *
     * - prices always come from the database, never from the request
     * - the price of each book is saved on the order item
     * - stock is only checked here, it is NOT deducted (that happens on "shipped")
     * - everything runs in one transaction: either the whole order is saved or nothing
     *
     * @param  array{location: string, payment_info: string, items: array<int, array{book_id: int, quantity: int, return_date: string}>}  $data
     */
    public function create(User $user, array $data): Order
    {
        $order = DB::transaction(function () use ($user, $data) {
            $books = Book::whereIn('id', array_column($data['items'], 'book_id'))
                ->get()
                ->keyBy('id');

            $order = $user->orders()->create([
                'status' => OrderStatus::Preparing,
                'payment_status' => PaymentStatus::Unpaid,
                'location' => $data['location'],
                'payment_info' => $data['payment_info'],
                'total_price' => 0,
            ]);

            $total = 0;

            foreach ($data['items'] as $item) {
                $book = $books[$item['book_id']];

                if ($book->quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => __('messages.insufficient_stock', [
                            'book' => $book->id,
                            'available' => $book->quantity,
                        ]),
                    ]);
                }

                $order->items()->create([
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $book->price,
                    'return_date' => $item['return_date'],
                ]);

                $total += (float) $book->price * $item['quantity'];
            }

            $order->update(['total_price' => round($total, 2)]);

            return $order->load('items.book');
        });

        // Tell the library owner (admin) about the new order. Done after the commit.
        NotificationService::notifyAdminNewOrder($order->id, $user->name);

        return $order;
    }
}
