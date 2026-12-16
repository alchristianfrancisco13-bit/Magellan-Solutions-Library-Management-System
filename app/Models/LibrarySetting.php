<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'library_name',
    'library_email',
    'library_phone',
    'library_address',
    'library_hours',
    'currency_symbol',
    'daily_fine_rate',
    'max_active_borrowings',
    'default_loan_days',
    'max_renewals',
    'default_renewal_days',
])]
class LibrarySetting extends Model
{
    public const string CACHE_KEY = 'library_settings.current';

    /**
     * Flush cached settings when a record is saved or deleted.
     */
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_fine_rate' => 'float',
            'max_active_borrowings' => 'integer',
            'default_loan_days' => 'integer',
            'max_renewals' => 'integer',
            'default_renewal_days' => 'integer',
        ];
    }

    /**
     * Retrieve the active library settings with safe defaults.
     *
     * @return array<string, int|float|string>
     */
    public static function current(): array
    {
        $defaults = [
            'library_name' => 'Magellan Solutions Library',
            'library_email' => 'library@magellan-solutions.com',
            'library_phone' => '+63 (02) 8888-5427',
            'library_address' => 'Magellan Solutions Library Desk, Manila, Philippines',
            'library_hours' => 'Mon – Fri, 8:00 AM – 6:00 PM',
            'currency_symbol' => '₱',
            'daily_fine_rate' => Borrowing::DAILY_FINE_RATE,
            'max_active_borrowings' => Borrowing::MAX_ACTIVE_BORROWINGS,
            'default_loan_days' => Borrowing::MAX_BORROW_DAYS,
            'max_renewals' => Borrowing::MAX_RENEWALS,
            'default_renewal_days' => Borrowing::DEFAULT_RENEWAL_DAYS,
        ];

        return Cache::remember(self::CACHE_KEY, 300, function () use ($defaults): array {
            if (! Schema::hasTable('library_settings')) {
                return $defaults;
            }

            $record = self::query()->first();
            if (! $record) {
                return $defaults;
            }

            return [
                'library_name' => $record->library_name,
                'library_email' => $record->library_email,
                'library_phone' => $record->library_phone,
                'library_address' => $record->library_address,
                'library_hours' => $record->library_hours,
                'currency_symbol' => $record->currency_symbol,
                'daily_fine_rate' => (float) $record->daily_fine_rate,
                'max_active_borrowings' => (int) $record->max_active_borrowings,
                'default_loan_days' => min(Borrowing::MAX_BORROW_DAYS, max(1, (int) $record->default_loan_days)),
                'max_renewals' => (int) $record->max_renewals,
                'default_renewal_days' => (int) $record->default_renewal_days,
            ];
        });
    }

    /**
     * Format an amount using the configured library currency symbol.
     */
    public static function formatMoney(float|int|string|null $amount): string
    {
        $symbol = (string) (self::current()['currency_symbol'] ?? '₱');

        return $symbol.number_format((float) ($amount ?? 0), 2);
    }
}
