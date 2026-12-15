<?php

namespace Database\Factories;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Borrowing>
 */
class BorrowingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = now()->subDays(3);

        return [
            'book_id' => Book::factory(),
            'member_id' => Member::factory(),
            'borrowed_at' => $borrowedAt->toDateString(),
            'due_at' => $borrowedAt->copy()->addDays(14)->toDateString(),
            'returned_at' => null,
            'status' => BorrowingStatus::Borrowed,
            'fine_amount' => 0,
            'notes' => null,
        ];
    }

    /**
     * Indicate that the borrowing has been returned.
     */
    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'returned_at' => now()->toDateString(),
            'status' => BorrowingStatus::Returned,
        ]);
    }

    /**
     * Indicate that the borrowing is currently overdue.
     */
    public function overdue(int $daysOverdue = 5): static
    {
        $dueAt = now()->subDays($daysOverdue);

        return $this->state(fn (array $attributes): array => [
            'borrowed_at' => $dueAt->copy()->subDays(14)->toDateString(),
            'due_at' => $dueAt->toDateString(),
            'returned_at' => null,
            'status' => BorrowingStatus::Borrowed,
        ]);
    }
}
