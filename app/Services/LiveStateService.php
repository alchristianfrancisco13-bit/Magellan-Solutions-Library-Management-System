<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\BookReview;
use App\Models\BookWishlist;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LiveStateService
{
    public const CACHE_KEY = 'library_live_seq';

    /**
     * Register Eloquent model observers to bump the live state sequence on mutations.
     */
    public static function registerModelWatchers(): void
    {
        $models = [
            Book::class,
            Borrowing::class,
            BorrowReturn::class,
            BookReservation::class,
            BookReview::class,
            BookWishlist::class,
            Category::class,
            Member::class,
            LibrarySetting::class,
            ActivityLog::class,
            User::class,
            DatabaseNotification::class,
        ];

        $bump = static function (): void {
            self::bump();
        };

        foreach ($models as $modelClass) {
            $modelClass::saved($bump);
            $modelClass::deleted($bump);
        }
    }

    /**
     * Bump the shared live state sequence counter safely across processes.
     */
    public static function bump(): void
    {
        try {
            if (! Cache::has(self::CACHE_KEY)) {
                Cache::forever(self::CACHE_KEY, 1);

                return;
            }

            Cache::increment(self::CACHE_KEY);
        } catch (\Throwable) {
            // Ignore cache errors during early bootstrap or migrations before cache table exists.
        }
    }

    /**
     * Compute the current live state version hash and unread notification count for a user.
     *
     * @return array{version: string, unreadCount: int}
     */
    public function snapshotFor(?User $user): array
    {
        $seq = 0;

        try {
            $seq = (int) Cache::get(self::CACHE_KEY, 0);
        } catch (\Throwable) {
            $seq = 0;
        }

        if (! $user) {
            return [
                'version' => sha1('guest|'.$seq.'|'.now()->toDateString()),
                'unreadCount' => 0,
            ];
        }

        $row = DB::selectOne(
            "SELECT
                (SELECT COALESCE(MAX(updated_at), '') FROM books) AS books_at,
                (SELECT COUNT(*) FROM books) AS books_cnt,
                (SELECT COALESCE(SUM(available_copies), 0) FROM books) AS books_avail,
                (SELECT COALESCE(MAX(updated_at), '') FROM borrowings) AS brw_at,
                (SELECT COUNT(*) FROM borrowings) AS brw_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM borrow_returns) AS ret_at,
                (SELECT COUNT(*) FROM borrow_returns) AS ret_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM book_reservations) AS res_at,
                (SELECT COUNT(*) FROM book_reservations) AS res_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM book_reviews) AS rev_at,
                (SELECT COUNT(*) FROM book_reviews) AS rev_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM book_wishlists) AS wish_at,
                (SELECT COUNT(*) FROM book_wishlists) AS wish_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM categories) AS cat_at,
                (SELECT COUNT(*) FROM categories) AS cat_cnt,
                (SELECT COALESCE(MAX(updated_at), '') FROM members) AS mem_at,
                (SELECT COUNT(*) FROM members) AS mem_cnt,
                (SELECT COALESCE(MAX(id), 0) FROM activity_logs) AS act_id,
                (SELECT COALESCE(MAX(updated_at), '') FROM library_settings) AS set_at,
                (SELECT COALESCE(MAX(updated_at), '') FROM notifications WHERE notifiable_id = ? AND notifiable_type = ?) AS ntf_at,
                (SELECT COUNT(*) FROM notifications WHERE notifiable_id = ? AND notifiable_type = ?) AS ntf_cnt,
                (SELECT COALESCE(SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END), 0) FROM notifications WHERE notifiable_id = ? AND notifiable_type = ?) AS ntf_unread",
            [
                $user->id,
                User::class,
                $user->id,
                User::class,
                $user->id,
                User::class,
            ],
        );

        $unreadCount = (int) ($row->ntf_unread ?? 0);

        $fingerprint = implode('|', [
            $seq,
            now()->toDateString(),
            $user->id,
            $user->role->value,
            $row->books_at ?? '',
            $row->books_cnt ?? 0,
            $row->books_avail ?? 0,
            $row->brw_at ?? '',
            $row->brw_cnt ?? 0,
            $row->ret_at ?? '',
            $row->ret_cnt ?? 0,
            $row->res_at ?? '',
            $row->res_cnt ?? 0,
            $row->rev_at ?? '',
            $row->rev_cnt ?? 0,
            $row->wish_at ?? '',
            $row->wish_cnt ?? 0,
            $row->cat_at ?? '',
            $row->cat_cnt ?? 0,
            $row->mem_at ?? '',
            $row->mem_cnt ?? 0,
            $row->act_id ?? 0,
            $row->set_at ?? '',
            $row->ntf_at ?? '',
            $row->ntf_cnt ?? 0,
            $unreadCount,
        ]);

        return [
            'version' => sha1($fingerprint),
            'unreadCount' => $unreadCount,
        ];
    }
}
