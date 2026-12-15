<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_categories_can_be_listed_created_updated_and_deleted(): void
    {
        $createResponse = $this->post('/categories', [
            'name' => 'Philosophy',
            'description' => 'Classic philosophical works.',
        ]);

        $createResponse->assertRedirect('/categories');

        $category = Category::where('slug', 'philosophy')->firstOrFail();

        $indexResponse = $this->get('/categories');
        $indexResponse->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Categories/Index')
                ->has('categories', 1)
                ->where('categories.0.name', 'Philosophy')
            );

        $updateResponse = $this->put('/categories/'.$category->id, [
            'name' => 'Modern Philosophy',
            'description' => 'Updated description.',
        ]);

        $updateResponse->assertRedirect('/categories');
        $category->refresh();
        $this->assertSame('modern-philosophy', $category->slug);

        Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'Meditations',
            'total_copies' => 3,
            'available_copies' => 2,
        ]);

        $this->get('/categories/'.$category->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Categories/Show')
                ->where('category.name', 'Modern Philosophy')
                ->where('summary.totalTitles', 1)
                ->where('summary.totalCopies', 3)
                ->where('summary.availableCopies', 2)
                ->has('books', 1)
                ->where('books.0.title', 'Meditations')
            );

        $deleteResponse = $this->delete('/categories/'.$category->id);
        $deleteResponse->assertRedirect('/categories');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
}
