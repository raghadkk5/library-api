<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeBook(int $quantity = 10, float $price = 25): Book
    {
        return Book::create([
            'title' => 'Test Book',
            'author' => 'Someone',
            'category_id' => Category::firstOrCreate(['name' => 'Testing'])->id,
            'quantity' => $quantity,
            'price' => $price,
        ]);
    }

    private function orderPayload(Book $book, int $quantity = 2): array
    {
        return [
            'location' => 'Damascus',
            'payment_info' => 'Cash',
            'items' => [[
                'book_id' => $book->id,
                'quantity' => $quantity,
                'return_date' => now()->addDays(7)->toDateString(),
            ]],
        ];
    }

    private function createOrderFor(User $user, Book $book, int $quantity = 2): Order
    {
        return app(OrderService::class)->create($user, $this->orderPayload($book, $quantity));
    }

    public function test_order_price_comes_from_the_database_and_stock_is_not_deducted(): void
    {
        $book = $this->makeBook(10, 25);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/orders', $this->orderPayload($book, 2))
            ->assertCreated()
            ->assertJsonPath('data.total_price', '50.00')
            ->assertJsonPath('data.status', 'preparing')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.items.0.unit_price', '25.00');

        $this->assertSame(10, $book->fresh()->quantity);
    }

    public function test_order_is_rejected_when_quantity_is_not_available(): void
    {
        $book = $this->makeBook(1);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/orders', $this->orderPayload($book, 5))->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_return_date_must_be_in_the_future(): void
    {
        $book = $this->makeBook();
        Sanctum::actingAs(User::factory()->create());

        $payload = $this->orderPayload($book);
        $payload['items'][0]['return_date'] = now()->subDay()->toDateString();

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.return_date');
    }

    public function test_user_sees_only_his_own_orders(): void
    {
        $book = $this->makeBook();
        $mine = User::factory()->create();
        $other = User::factory()->create();
        $this->createOrderFor($mine, $book);
        $othersOrder = $this->createOrderFor($other, $book);

        Sanctum::actingAs($mine);

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/orders/'.$othersOrder->id)->assertNotFound();
    }

    public function test_shipping_deducts_stock_exactly_once(): void
    {
        $book = $this->makeBook(10);
        $order = $this->createOrderFor(User::factory()->create(), $book, 3);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped')
            ->assertJsonPath('data.stock_deducted', true);

        $this->assertSame(7, $book->fresh()->quantity);

        // Shipping again is refused and the stock does not change.
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable();
        $this->assertSame(7, $book->fresh()->quantity);

        // Moving to "received" does not touch the stock either.
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'received'])->assertOk();
        $this->assertSame(7, $book->fresh()->quantity);
    }

    public function test_status_cannot_skip_a_step(): void
    {
        $order = $this->createOrderFor(User::factory()->create(), $this->makeBook());

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'received'])
            ->assertUnprocessable();
    }

    public function test_shipping_fails_when_stock_ran_out_in_the_meantime(): void
    {
        $book = $this->makeBook(5);
        $order = $this->createOrderFor(User::factory()->create(), $book, 4);
        $book->update(['quantity' => 1]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertUnprocessable();

        $this->assertSame(1, $book->fresh()->quantity);
        $this->assertSame('preparing', $order->fresh()->status->value);
    }

    public function test_admin_can_list_filter_and_change_payment_status(): void
    {
        $user = User::factory()->create();
        $book = $this->makeBook();
        $first = $this->createOrderFor($user, $book);
        $this->createOrderFor($user, $book);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/admin/orders/{$first->id}/status", ['status' => 'shipped'])->assertOk();

        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(2, 'data.data');
        $this->getJson('/api/admin/orders?status=shipped')->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/admin/orders?status=nonsense')->assertUnprocessable();
        $this->getJson("/api/admin/orders/{$first->id}")->assertOk()->assertJsonPath('data.id', $first->id);

        $this->patchJson("/api/admin/orders/{$first->id}/payment-status", ['payment_status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid');
    }

    public function test_borrower_can_confirm_receiving_only_after_shipping(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrderFor($user, $this->makeBook());

        Sanctum::actingAs($user);
        $this->patchJson("/api/orders/{$order->id}/receive")->assertUnprocessable();

        $order->update(['status' => 'shipped']);
        $this->patchJson("/api/orders/{$order->id}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', 'received');
    }

    public function test_admin_gets_a_notification_when_an_order_is_created(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->createOrderFor(User::factory()->create(['name' => 'Sara']), $this->makeBook());

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'new_order',
            'order_id' => $order->id,
        ]);
        $this->assertSame(1, Notification::count());
    }
}
