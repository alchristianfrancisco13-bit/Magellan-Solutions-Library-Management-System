<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');

        $books = [
            [
                'category_slug' => 'computer-science',
                'isbn' => '9780132350884',
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'publisher' => 'Prentice Hall',
                'published_year' => 2008,
                'shelf_location' => 'CS-101',
                'total_copies' => 5,
                'available_copies' => 5,
                'description' => 'A handbook of agile software craftsmanship.',
            ],
            [
                'category_slug' => 'computer-science',
                'isbn' => '9780201633610',
                'title' => 'Design Patterns',
                'author' => 'Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides',
                'publisher' => 'Addison-Wesley',
                'published_year' => 1994,
                'shelf_location' => 'CS-104',
                'total_copies' => 3,
                'available_copies' => 3,
                'description' => 'Elements of reusable object-oriented software.',
            ],
            [
                'category_slug' => 'computer-science',
                'isbn' => '9781491950357',
                'title' => 'Designing Data-Intensive Applications',
                'author' => 'Martin Kleppmann',
                'publisher' => "O'Reilly Media",
                'published_year' => 2017,
                'shelf_location' => 'CS-202',
                'total_copies' => 4,
                'available_copies' => 4,
                'description' => 'The big ideas behind reliable, scalable, and maintainable systems.',
            ],
            [
                'category_slug' => 'fiction',
                'isbn' => '9780743273565',
                'title' => 'The Great Gatsby',
                'author' => 'F. Scott Fitzgerald',
                'publisher' => 'Scribner',
                'published_year' => 1925,
                'shelf_location' => 'FIC-12',
                'total_copies' => 6,
                'available_copies' => 6,
                'description' => 'A portrait of the Jazz Age in all of its decadence and excess.',
            ],
            [
                'category_slug' => 'fiction',
                'isbn' => '9780061120084',
                'title' => 'To Kill a Mockingbird',
                'author' => 'Harper Lee',
                'publisher' => 'Harper Perennial',
                'published_year' => 1960,
                'shelf_location' => 'FIC-18',
                'total_copies' => 4,
                'available_copies' => 4,
                'description' => 'A classic novel of justice and compassion in the American South.',
            ],
            [
                'category_slug' => 'science-math',
                'isbn' => '9780553380163',
                'title' => 'A Brief History of Time',
                'author' => 'Stephen Hawking',
                'publisher' => 'Bantam',
                'published_year' => 1988,
                'shelf_location' => 'SCI-05',
                'total_copies' => 3,
                'available_copies' => 3,
                'description' => 'Landmark volume in science writing on cosmology and black holes.',
            ],
            [
                'category_slug' => 'history',
                'isbn' => '9780062316110',
                'title' => 'Sapiens: A Brief History of Humankind',
                'author' => 'Yuval Noah Harari',
                'publisher' => 'Harper',
                'published_year' => 2015,
                'shelf_location' => 'HIS-09',
                'total_copies' => 5,
                'available_copies' => 5,
                'description' => 'A sweeping narrative of human history from the Stone Age to the 21st century.',
            ],
            [
                'category_slug' => 'business-economics',
                'isbn' => '9780307887894',
                'title' => 'The Lean Startup',
                'author' => 'Eric Ries',
                'publisher' => 'Crown Business',
                'published_year' => 2011,
                'shelf_location' => 'BUS-03',
                'total_copies' => 3,
                'available_copies' => 3,
                'description' => 'How today’s entrepreneurs use continuous innovation to create radically successful businesses.',
            ],
        ];

        foreach ($books as $bookData) {
            $categoryId = $categories[$bookData['category_slug']] ?? null;
            unset($bookData['category_slug']);

            Book::firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [...$bookData, 'category_id' => $categoryId],
            );
        }
    }
}
