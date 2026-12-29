<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Checks that the two parts of the project (orders/auth and books/categories/reports) work together.
 */
class LibraryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function makeBook(): Book
    {
        return Book::create([
            'title' => 'Test Book',
            'author' => 'Someone',
            'category_id' => Category::create(['name' => 'Novels'])->id,
            'quantity' => 5,
            'price' => 10,
        ]);
    }

    public function test_books_and_categories_need_a_login(): void
    {
        $this->getJson('/api/books')->assertUnauthorized()->assertJsonPath('status', false);
        $this->getJson('/api/categories')->assertUnauthorized();
    }

    public function test_borrower_can_browse_books_and_categories(): void
    {
        $book = $this->makeBook();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/books')->assertOk()->assertJsonPath('data.data.0.id', $book->id);
        $this->getJson('/api/books?search=Test')->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/books?category_id='.$book->category_id)->assertOk()->assertJsonCount(1, 'data.data');
        $this->getJson('/api/books/'.$book->id)->assertOk();
        $this->getJson('/api/categories')->assertOk();
    }

    public function test_only_admin_can_add_categories(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/admin/categories', ['name' => 'History'])->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/admin/categories', ['name' => 'History'])->assertCreated();
    }

    public function test_borrower_can_toggle_favorites(): void
    {
        $book = $this->makeBook();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/favorites/{$book->id}/toggle")->assertCreated()->assertJsonPath('data.favorited', true);
        $this->getJson('/api/favorites')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/favorites/{$book->id}/toggle")->assertOk()->assertJsonPath('data.favorited', false);
    }

    public function test_admin_can_open_the_reports(): void
    {
        $today = now()->toDateString();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/reports/orders?from_date={$today}&to_date={$today}")->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/reports/orders?from_date={$today}&to_date={$today}")
            ->assertOk()
            ->assertJsonPath('data.total_orders', 0);
        $this->getJson("/api/reports/borrowed-books?from_date={$today}&to_date={$today}")
            ->assertOk()
            ->assertJsonPath('data.total_borrowed_books', 0);
    }
}
