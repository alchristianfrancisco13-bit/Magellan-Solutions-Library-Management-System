<?php

namespace Database\Seeders;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;
use Illuminate\Database\Seeder;

class BorrowingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Borrowing::exists()) {
            return;
        }

        $cleanCode = Book::where('isbn', '9780132350884')->first();
        $ddia = Book::where('isbn', '9781491950357')->first();
        $sapiens = Book::where('isbn', '9780062316110')->first();
        $gatsby = Book::where('isbn', '9780743273565')->first();

        $elena = Member::where('member_code', 'LIB-1001')->first();
        $marco = Member::where('member_code', 'LIB-1002')->first();
        $clara = Member::where('member_code', 'LIB-1003')->first();

        if ($cleanCode && $elena) {
            Borrowing::create([
                'book_id' => $cleanCode->id,
                'member_id' => $elena->id,
                'borrowed_at' => now()->subDays(4)->toDateString(),
                'due_at' => now()->addDays(10)->toDateString(),
                'status' => BorrowingStatus::Borrowed,
                'fine_amount' => 0,
                'notes' => 'Regular 14-day loan.',
            ]);
            $cleanCode->decrement('available_copies');
        }

        if ($ddia && $marco) {
            Borrowing::create([
                'book_id' => $ddia->id,
                'member_id' => $marco->id,
                'borrowed_at' => now()->subDays(18)->toDateString(),
                'due_at' => now()->subDays(4)->toDateString(),
                'status' => BorrowingStatus::Borrowed,
                'fine_amount' => 0,
                'notes' => 'Pending overdue return.',
            ]);
            $ddia->decrement('available_copies');
        }

        if ($sapiens && $clara) {
            Borrowing::create([
                'book_id' => $sapiens->id,
                'member_id' => $clara->id,
                'borrowed_at' => now()->subDays(20)->toDateString(),
                'due_at' => now()->subDays(6)->toDateString(),
                'returned_at' => now()->subDays(3)->toDateString(),
                'status' => BorrowingStatus::Returned,
                'fine_amount' => 3.00,
                'notes' => 'Returned 3 days late; fine settled.',
            ]);
        }

        if ($gatsby && $elena) {
            Borrowing::create([
                'book_id' => $gatsby->id,
                'member_id' => $elena->id,
                'borrowed_at' => now()->subDays(12)->toDateString(),
                'due_at' => now()->addDays(2)->toDateString(),
                'returned_at' => now()->subDays(2)->toDateString(),
                'status' => BorrowingStatus::Returned,
                'fine_amount' => 0,
                'notes' => 'Returned on time.',
            ]);
        }
    }
}
