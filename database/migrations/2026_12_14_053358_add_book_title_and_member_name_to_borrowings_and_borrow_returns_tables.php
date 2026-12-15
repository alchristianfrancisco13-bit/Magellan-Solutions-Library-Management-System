<?php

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
        Schema::table('borrowings', function (Blueprint $table): void {
            $table->string('book_title')->nullable()->after('book_id');
            $table->string('member_name')->nullable()->after('member_id');
        });

        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->string('book_title')->nullable()->after('book_id');
            $table->string('member_name')->nullable()->after('member_id');
        });

        $this->backfillNames('borrowings');
        $this->backfillNames('borrow_returns');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->dropColumn(['book_title', 'member_name']);
        });

        Schema::table('borrowings', function (Blueprint $table): void {
            $table->dropColumn(['book_title', 'member_name']);
        });
    }

    /**
     * Backfill book_title and member_name columns from related books and members.
     */
    private function backfillNames(string $table): void
    {
        $rows = DB::table($table)
            ->leftJoin('books', 'books.id', '=', "{$table}.book_id")
            ->leftJoin('members', 'members.id', '=', "{$table}.member_id")
            ->select([
                "{$table}.id",
                'books.title as book_title',
                'members.name as member_name',
            ])
            ->get();

        foreach ($rows as $row) {
            DB::table($table)
                ->where('id', $row->id)
                ->update([
                    'book_title' => $row->book_title,
                    'member_name' => $row->member_name,
                ]);
        }
    }
};
