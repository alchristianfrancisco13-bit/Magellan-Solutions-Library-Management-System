<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_library_statistics(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $category = Category::factory()->create();
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'total_copies' => 4,
            'available_copies' => 3,
        ]);
        $member = Member::factory()->create();
        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Dashboard')
                ->where('stats.totalTitles', 1)
                ->where('stats.totalCopies', 4)
                ->where('stats.availableCopies', 3)
                ->where('stats.activeBorrowings', 1)
            );
    }
}
