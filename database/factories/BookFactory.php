<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $totalCopies = fake()->numberBetween(2, 8);

        return [
            'category_id' => Category::factory(),
            'isbn' => fake()->unique()->isbn13(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'published_year' => fake()->numberBetween(1980, 2026),
            'shelf_location' => fake()->randomElement(['A', 'B', 'C', 'D']).'-'.fake()->numberBetween(1, 30),
            'total_copies' => $totalCopies,
            'available_copies' => $totalCopies,
            'description' => fake()->paragraph(),
        ];
    }

    /**
     * Indicate that no copies of this book are currently available.
     */
    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'available_copies' => 0,
        ]);
    }
}
