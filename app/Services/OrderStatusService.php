<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    /**
     * Move an order to its next status (preparing -> shipped -> received).
     * When the order becomes "shipped" the book quantities are deducted.
     */
    public function changeStatus(Order $order, OrderStatus $newStatus): Order
    {
        return DB::transaction(function () use ($order, $newStatus) {
            // Lock the order row so two requests can not change it at the same time.
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->status->next() !== $newStatus) {
                throw ValidationException::withMessages([
                    'status' => __('messages.invalid_status_transition', [
                        'from' => $order->status->value,
                        'to' => $newStatus->value,
                    ]),
                ]);
            }

            if ($newStatus === OrderStatus::Shipped) {
                $this->deductStock($order);
            }

            $order->status = $newStatus;
            $order->save();

            return $order->load('items.book');
        });
    }

    /**
     * Subtract the ordered quantities from the books, only once per order.
     */
    private function deductStock(Order $order): void
    {
        // Safety net: never deduct the same order twice.
        if ($order->stock_deducted) {
            return;
        }

        $items = $order->items;

        // Lock the books (always in id order, to avoid deadlocks between two orders).
        $books = Book::whereIn('id', $items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $book = $books[$item->book_id];

            if ($book->quantity < $item->quantity) {
                throw ValidationException::withMessages([
                    'status' => __('messages.insufficient_stock', [
                        'book' => $book->id,
                        'available' => $book->quantity,
                    ]),
                ]);
            }

            $book->decrement('quantity', $item->quantity);
        }

        $order->stock_deducted = true;
    }
}
