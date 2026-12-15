<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_books_index_can_be_rendered_and_filtered(): void
    {
        $cs = Category::factory()->create(['name' => 'Computer Science', 'slug' => 'computer-science']);
        $fiction = Category::factory()->create(['name' => 'Fiction', 'slug' => 'fiction']);

        Book::factory()->create([
            'category_id' => $cs->id,
            'title' => 'Refactoring',
            'author' => 'Martin Fowler',
        ]);
        Book::factory()->create([
            'category_id' => $fiction->id,
            'title' => 'Dune',
            'author' => 'Frank Herbert',
        ]);

        $response = $this->get('/books?search=Refactoring&category_id='.$cs->id);

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Books/Index')
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Refactoring')
            );
    }

    public function test_a_book_can_be_created_viewed_updated_and_deleted(): void
    {
        $category = Category::factory()->create();

        $this->get('/books/create')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page->component('Books/Create'));

        $createResponse = $this->post('/books', [
            'category_id' => $category->id,
            'isbn' => '9780134685991',
            'title' => 'Effective Java',
            'author' => 'Joshua Bloch',
            'publisher' => 'Addison-Wesley',
            'published_year' => 2018,
            'shelf_location' => 'CS-301',
            'total_copies' => 5,
            'description' => 'Best practices for the Java platform.',
        ]);

        $book = Book::where('isbn', '9780134685991')->firstOrFail();
        $createResponse->assertRedirect('/books/'.$book->id);
        $this->assertSame(5, $book->available_copies);

        $this->get('/books/'.$book->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Books/Show')
                ->where('book.title', 'Effective Java')
            );

        $updateResponse = $this->put('/books/'.$book->id, [
            'category_id' => $category->id,
            'isbn' => '9780134685991',
            'title' => 'Effective Java (3rd Edition)',
            'author' => 'Joshua Bloch',
            'publisher' => 'Addison-Wesley',
            'published_year' => 2018,
            'shelf_location' => 'CS-302',
            'total_copies' => 7,
            'description' => 'Updated edition.',
        ]);

        $updateResponse->assertRedirect('/books');
        $book->refresh();
        $this->assertSame('Effective Java (3rd Edition)', $book->title);
        $this->assertSame(7, $book->available_copies);

        $deleteResponse = $this->delete('/books/'.$book->id);
        $deleteResponse->assertRedirect('/books');
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_a_book_with_active_borrowings_cannot_be_deleted_or_reduced_below_borrowed_count(): void
    {
        $book = Book::factory()->create([
            'total_copies' => 2,
            'available_copies' => 1,
        ]);
        Borrowing::factory()->create(['book_id' => $book->id]);

        $deleteResponse = $this->delete('/books/'.$book->id);
        $deleteResponse->assertRedirect('/books')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('books', ['id' => $book->id]);

        $updateResponse = $this->put('/books/'.$book->id, [
            'isbn' => $book->isbn,
            'title' => $book->title,
            'author' => $book->author,
            'total_copies' => 0,
        ]);
        $updateResponse->assertSessionHasErrors('total_copies');
    }

    public function test_a_book_cover_image_can_be_uploaded_replaced_removed_and_cleaned_up(): void
    {
        Storage::fake('public');

        $firstCover = UploadedFile::fake()->image('cover1.jpg', 400, 600);

        $this->post('/books', [
            'isbn' => '9780596007126',
            'title' => 'Head First Design Patterns',
            'author' => 'Eric Freeman',
            'total_copies' => 2,
            'cover_image' => $firstCover,
        ])->assertRedirect();

        $book = Book::where('isbn', '9780596007126')->firstOrFail();
        $firstPath = $book->cover_image;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $secondCover = UploadedFile::fake()->image('cover2.png', 400, 600);

        $this->post('/books/'.$book->id, [
            '_method' => 'put',
            'isbn' => $book->isbn,
            'title' => $book->title,
            'author' => $book->author,
            'total_copies' => 2,
            'cover_image' => $secondCover,
        ])->assertRedirect('/books');

        $book->refresh();
        $secondPath = $book->cover_image;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->post('/books/'.$book->id, [
            '_method' => 'put',
            'isbn' => $book->isbn,
            'title' => $book->title,
            'author' => $book->author,
            'total_copies' => 2,
            'remove_cover_image' => true,
        ])->assertRedirect('/books');

        $book->refresh();
        $this->assertNull($book->cover_image);
        Storage::disk('public')->assertMissing($secondPath);

        $thirdCover = UploadedFile::fake()->image('cover3.webp', 400, 600);
        $this->post('/books/'.$book->id, [
            '_method' => 'put',
            'isbn' => $book->isbn,
            'title' => $book->title,
            'author' => $book->author,
            'total_copies' => 2,
            'cover_image' => $thirdCover,
        ])->assertRedirect('/books');

        $book->refresh();
        $thirdPath = $book->cover_image;
        Storage::disk('public')->assertExists($thirdPath);

        $this->delete('/books/'.$book->id)->assertRedirect('/books');
        Storage::disk('public')->assertMissing($thirdPath);
    }

    public function test_invalid_book_cover_upload_is_rejected(): void
    {
        Storage::fake('public');

        $this->post('/books', [
            'isbn' => '9780131103627',
            'title' => 'The C Programming Language',
            'author' => 'Brian Kernighan',
            'total_copies' => 1,
            'cover_image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('cover_image');
    }
}
