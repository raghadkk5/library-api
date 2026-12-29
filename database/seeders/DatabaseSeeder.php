<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\User;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts:
     *   admin    -> phone 0900000001 / password admin1234
     *   borrower -> phone 0900000002 / password user1234
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Library Admin',
            'phone' => '0900000001',
            'password' => 'admin1234',
        ]);

        $borrower = User::factory()->create([
            'name' => 'Test Borrower',
            'phone' => '0900000002',
            'password' => 'user1234',
            'location' => 'Damascus, Mazzeh',
        ]);

        $this->call(BookSeeder::class);

        $this->seedDemoOrders($borrower);
    }

    /**
     * Three fake orders, one in each status. They are created through the real
     * services, so the stock and the totals are consistent.
     */
    private function seedDemoOrders(User $borrower): void
    {
        $orders = app(OrderService::class);
        $statuses = app(OrderStatusService::class);

        $books = Book::orderBy('id')->take(4)->get();
        $returnDate = now()->addDays(14)->toDateString();

        // 1) Still being prepared and unpaid.
        $orders->create($borrower, [
            'location' => 'Damascus, Mazzeh',
            'payment_info' => 'Cash on delivery',
            'items' => [
                ['book_id' => $books[0]->id, 'quantity' => 1, 'return_date' => $returnDate],
                ['book_id' => $books[1]->id, 'quantity' => 2, 'return_date' => $returnDate],
            ],
        ]);

        // 2) Shipped and paid (stock is deducted here).
        $shipped = $orders->create($borrower, [
            'location' => 'Damascus, Mazzeh',
            'payment_info' => 'Cash on delivery',
            'items' => [
                ['book_id' => $books[2]->id, 'quantity' => 1, 'return_date' => $returnDate],
            ],
        ]);
        $statuses->changeStatus($shipped, OrderStatus::Shipped);
        $shipped->update(['payment_status' => PaymentStatus::Paid]);

        // 3) Already received and paid.
        $received = $orders->create($borrower, [
            'location' => 'Damascus, Mazzeh',
            'payment_info' => 'Cash on delivery',
            'items' => [
                ['book_id' => $books[3]->id, 'quantity' => 2, 'return_date' => $returnDate],
            ],
        ]);
        $statuses->changeStatus($received, OrderStatus::Shipped);
        $statuses->changeStatus($received, OrderStatus::Received);
        $received->update(['payment_status' => PaymentStatus::Paid]);
    }
}
