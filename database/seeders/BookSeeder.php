<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Demo categories and books (the demo orders point to these books).
 */
class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['Clean Code', 'Robert C. Martin', 'Programming', 10, 25.00],
            ['The Pragmatic Programmer', 'Andrew Hunt', 'Programming', 8, 30.00],
            ['Sapiens', 'Yuval Noah Harari', 'History', 12, 18.50],
            ['The Alchemist', 'Paulo Coelho', 'Novels', 15, 12.00],
            ['Atomic Habits', 'James Clear', 'Self-development', 6, 20.00],
        ];

        foreach ($books as [$title, $author, $categoryName, $quantity, $price]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            Book::create([
                'title' => $title,
                'author' => $author,
                'category_id' => $category->id,
                'quantity' => $quantity,
                'price' => $price,
                'description' => 'Sample book for testing.',
            ]);
        }
    }
}
