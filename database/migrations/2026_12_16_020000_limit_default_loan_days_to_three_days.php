<?php

use App\Models\Borrowing;
use App\Models\LibrarySetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('library_settings')) {
            DB::table('library_settings')
                ->where('default_loan_days', '>', Borrowing::MAX_BORROW_DAYS)
                ->update([
                    'default_loan_days' => Borrowing::MAX_BORROW_DAYS,
                    'updated_at' => now(),
                ]);

            Cache::forget(LibrarySetting::CACHE_KEY);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive rollback needed for borrowing duration cap.
    }
};
