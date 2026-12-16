<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    /**
     * Display the library configuration settings page.
     */
    public function index(): Response
    {
        return Inertia::render('Settings/Index', [
            'settings' => LibrarySetting::current(),
        ]);
    }

    /**
     * Update library rules, currency, and contact details.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'library_name' => ['required', 'string', 'max:255'],
            'library_email' => ['required', 'email', 'max:255'],
            'library_phone' => ['required', 'string', 'max:64'],
            'library_address' => ['required', 'string', 'max:255'],
            'library_hours' => ['required', 'string', 'max:255'],
            'currency_symbol' => ['required', 'string', Rule::in(['₱', '$'])],
            'daily_fine_rate' => ['required', 'numeric', 'min:0', 'max:1000'],
            'max_active_borrowings' => ['required', 'integer', 'min:1', 'max:20'],
            'default_loan_days' => ['required', 'integer', 'min:1', 'max:'.Borrowing::MAX_BORROW_DAYS],
            'max_renewals' => ['required', 'integer', 'min:0', 'max:10'],
            'default_renewal_days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        $record = LibrarySetting::query()->first();
        if ($record) {
            $record->update($validated);
        } else {
            LibrarySetting::create($validated);
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'updated',
            subjectType: 'Settings',
            subjectId: 1,
            subjectLabel: 'Library Settings',
            description: sprintf(
                'Updated library settings (%s, fine %s%.2f/day, max %d books).',
                $validated['currency_symbol'],
                $validated['currency_symbol'],
                (float) $validated['daily_fine_rate'],
                (int) $validated['max_active_borrowings'],
            ),
        );

        return back()->with('success', 'Library settings updated.');
    }
}
