<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Response;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::get('/', function (Request $request): Response|RedirectResponse {
        if ($request->user()?->isAdmin()) {
            return app(DashboardController::class)();
        }

        return redirect()->route('client.catalog');
    })->name('dashboard');

    Route::prefix('client')->name('client.')->group(function (): void {
        Route::get('/', [ClientPortalController::class, 'catalog'])->name('catalog');
        Route::get('/books/{book}', [ClientPortalController::class, 'show'])->name('books.show');
        Route::post('/borrow', [ClientPortalController::class, 'borrow'])->name('borrow');
        Route::get('/borrowings', [ClientPortalController::class, 'borrowings'])->name('borrowings');
        Route::get('/fines', [ClientPortalController::class, 'fines'])->name('fines');
        Route::get('/faqs', [ClientPortalController::class, 'faqs'])->name('faqs');
        Route::patch('/borrowings/{borrowing}/return', [ClientPortalController::class, 'requestReturn'])->name('borrowings.return');
    });

    Route::middleware('admin')->group(function (): void {
        Route::resource('books', BookController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);
        Route::get('/borrowers', [MemberController::class, 'borrowers'])->name('members.borrowers');
        Route::resource('members', MemberController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::get('/borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('/calendar', [BorrowingController::class, 'calendar'])->name('borrowings.calendar');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::post('/borrowings', [BorrowingController::class, 'store'])->name('borrowings.store');
        Route::patch('/borrowings/{borrowing}/confirm-borrow', [BorrowingController::class, 'confirmBorrow'])->name('borrowings.confirm-borrow');
        Route::patch('/borrowings/{borrowing}/reject-borrow', [BorrowingController::class, 'rejectBorrow'])->name('borrowings.reject-borrow');
        Route::patch('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnBook'])->name('borrowings.return');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    });
});
