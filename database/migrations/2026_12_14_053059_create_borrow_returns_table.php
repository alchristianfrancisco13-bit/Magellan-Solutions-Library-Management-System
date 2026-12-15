<?php

use App\Enums\BorrowingStatus;
use App\Models\Borrowing;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('borrow_returns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('borrowing_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('borrowed_at');
            $table->date('due_at');
            $table->date('return_requested_at')->nullable();
            $table->date('returned_at')->nullable();
            $table->string('status', 32)->index();
            $table->unsignedInteger('overdue_days')->default(0);
            $table->decimal('fine_amount', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $existingReturns = DB::table('borrowings')
            ->leftJoin('members', 'members.id', '=', 'borrowings.member_id')
            ->whereIn('borrowings.status', [
                BorrowingStatus::ReturnRequested->value,
                BorrowingStatus::Returned->value,
            ])
            ->select([
                'borrowings.id as borrowing_id',
                'borrowings.book_id',
                'borrowings.member_id',
                'members.user_id as requested_by_user_id',
                'borrowings.borrowed_at',
                'borrowings.due_at',
                'borrowings.return_requested_at',
                'borrowings.returned_at',
                'borrowings.status',
                'borrowings.fine_amount',
                'borrowings.notes',
                'borrowings.created_at',
                'borrowings.updated_at',
            ])
            ->orderBy('borrowings.id')
            ->get();

        foreach ($existingReturns as $row) {
            $dueDate = Carbon::parse($row->due_at)->startOfDay();
            $effectiveDate = Carbon::parse($row->return_requested_at ?? $row->returned_at ?? now())->startOfDay();
            $overdueDays = $effectiveDate->gt($dueDate)
                ? (int) $dueDate->diffInDays($effectiveDate)
                : 0;

            $fineAmount = (float) $row->fine_amount;
            if ($row->status === BorrowingStatus::Returned->value && Borrowing::DAILY_FINE_RATE > 0) {
                $overdueDays = (int) round($fineAmount / Borrowing::DAILY_FINE_RATE);
            }

            DB::table('borrow_returns')->insert([
                'borrowing_id' => $row->borrowing_id,
                'book_id' => $row->book_id,
                'member_id' => $row->member_id,
                'requested_by_user_id' => $row->requested_by_user_id,
                'confirmed_by_user_id' => null,
                'borrowed_at' => $row->borrowed_at,
                'due_at' => $row->due_at,
                'return_requested_at' => $row->return_requested_at,
                'returned_at' => $row->returned_at,
                'status' => $row->status,
                'overdue_days' => $overdueDays,
                'fine_amount' => $fineAmount,
                'notes' => $row->notes,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrow_returns');
    }
};
