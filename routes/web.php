<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LiveStateController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Models\Book;
use App\Models\Category;
use App\Services\DueDateReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::get('/explore', function (): Response {
    $featuredBooks = Book::query()
        ->with('category:id,name')
        ->orderBy('title')
        ->limit(6)
        ->get()
        ->map(fn (Book $book): array => [
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'category_name' => $book->category?->name,
            'available_copies' => $book->available_copies,
            'total_copies' => $book->total_copies,
            'cover_image_url' => $book->coverImageUrl(),
        ]);

    return Inertia::render('Welcome', [
        'featuredBooks' => $featuredBooks,
        'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        'stats' => [
            'titles' => Book::count(),
            'copies' => (int) Book::sum('total_copies'),
            'categories' => Category::count(),
        ],
    ]);
})->name('explore');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/login/code', [AuthenticatedSessionController::class, 'showCodeForm'])->name('login.code');
    Route::post('/login/code', [AuthenticatedSessionController::class, 'verifyCode'])
        ->middleware('throttle:10,1')
        ->name('login.code.verify');
    Route::post('/login/code/resend', [AuthenticatedSessionController::class, 'resendCode'])
        ->middleware('throttle:6,1')
        ->name('login.code.resend');
    Route::post('/login/code/cancel', [AuthenticatedSessionController::class, 'cancelCode'])->name('login.code.cancel');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/live-state', LiveStateController::class)->name('live-state');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/borrowings/{borrowing}/receipt', [BorrowingController::class, 'receiptPdf'])->name('borrowings.receipt');

    Route::get('/', function (Request $request): Response|RedirectResponse {
        if ($request->user()?->isAdmin()) {
            return app(DashboardController::class)(app(DueDateReminderService::class));
        }

        return redirect()->route('client.catalog');
    })->name('dashboard');

    Route::prefix('client')->name('client.')->group(function (): void {
        Route::get('/', [ClientPortalController::class, 'catalog'])->name('catalog');
        Route::get('/books/{book}', [ClientPortalController::class, 'show'])->name('books.show');
        Route::post('/books/{book}/reserve', [ClientPortalController::class, 'reserve'])->name('books.reserve');
        Route::post('/books/{book}/wishlist', [ClientPortalController::class, 'toggleWishlist'])->name('books.wishlist');
        Route::post('/books/{book}/reviews', [ClientPortalController::class, 'storeReview'])->name('books.reviews.store');
        Route::delete('/reviews/{review}', [ClientPortalController::class, 'destroyReview'])->name('reviews.destroy');
        Route::get('/wishlist', [ClientPortalController::class, 'wishlist'])->name('wishlist');
        Route::get('/reservations', [ClientPortalController::class, 'reservations'])->name('reservations');
        Route::delete('/reservations/{reservation}', [ClientPortalController::class, 'cancelReservation'])->name('reservations.cancel');
        Route::post('/borrow', [ClientPortalController::class, 'borrow'])->name('borrow');
        Route::get('/borrowings', [ClientPortalController::class, 'borrowings'])->name('borrowings');
        Route::patch('/borrowings/{borrowing}/cancel', [ClientPortalController::class, 'cancelBorrow'])->name('borrowings.cancel');
        Route::patch('/borrowings/{borrowing}/renew', [ClientPortalController::class, 'requestRenewal'])->name('borrowings.renew');
        Route::patch('/borrowings/{borrowing}/return', [ClientPortalController::class, 'requestReturn'])->name('borrowings.return');
        Route::get('/fines', [ClientPortalController::class, 'fines'])->name('fines');
        Route::post('/fines/{borrowing}/pay', [ClientPortalController::class, 'submitFinePayment'])->name('fines.submit');
        Route::get('/faqs', [ClientPortalController::class, 'faqs'])->name('faqs');
    });

    Route::middleware('admin')->group(function (): void {
        Route::get('/books/import-template', [BookController::class, 'importTemplate'])->name('books.import-template');
        Route::post('/books/import', [BookController::class, 'importCsv'])->name('books.import');
        Route::resource('books', BookController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);
        Route::get('/borrowers', [MemberController::class, 'borrowers'])->name('members.borrowers');
        Route::patch('/members/{member}/deactivate', [MemberController::class, 'deactivate'])->name('members.deactivate');
        Route::patch('/members/{member}/activate', [MemberController::class, 'activate'])->name('members.activate');
        Route::patch('/members/{member}/password', [MemberController::class, 'updatePassword'])->name('members.password.update');
        Route::resource('members', MemberController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::get('/borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('/fines', [BorrowingController::class, 'fines'])->name('borrowings.fines');
        Route::get('/reservations', [BorrowingController::class, 'reservations'])->name('borrowings.reservations');
        Route::post('/reservations/{reservation}/notify', [BorrowingController::class, 'notifyReservation'])->name('reservations.notify');
        Route::patch('/reservations/{reservation}/cancel', [BorrowingController::class, 'cancelReservation'])->name('reservations.cancel');
        Route::get('/calendar', [BorrowingController::class, 'calendar'])->name('borrowings.calendar');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/reports/csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/borrowings', [BorrowingController::class, 'store'])->name('borrowings.store');
        Route::patch('/borrowings/{borrowing}/confirm-borrow', [BorrowingController::class, 'confirmBorrow'])->name('borrowings.confirm-borrow');
        Route::patch('/borrowings/{borrowing}/reject-borrow', [BorrowingController::class, 'rejectBorrow'])->name('borrowings.reject-borrow');
        Route::patch('/borrowings/{borrowing}/approve-renewal', [BorrowingController::class, 'approveRenewal'])->name('borrowings.approve-renewal');
        Route::patch('/borrowings/{borrowing}/reject-renewal', [BorrowingController::class, 'rejectRenewal'])->name('borrowings.reject-renewal');
        Route::patch('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnBook'])->name('borrowings.return');
        Route::patch('/borrowings/{borrowing}/reject-return', [BorrowingController::class, 'rejectReturn'])->name('borrowings.reject-return');
        Route::patch('/borrowings/{borrowing}/pay-fine', [BorrowingController::class, 'markFinePaid'])->name('borrowings.pay-fine');
        Route::patch('/borrowings/{borrowing}/reject-fine-payment', [BorrowingController::class, 'rejectFinePayment'])->name('borrowings.reject-fine-payment');
        Route::patch('/borrowings/{borrowing}/unpay-fine', [BorrowingController::class, 'markFineUnpaid'])->name('borrowings.unpay-fine');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    });
});
