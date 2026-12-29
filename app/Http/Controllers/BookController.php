<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReview;
use App\Models\Borrowing;
use App\Models\Category;
use App\Services\BookImportSpreadsheetService;
use App\Services\DueDateReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    /**
     * Display a paginated listing of books.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id') ?: null;
        $availability = (string) $request->string('availability', 'all');

        $books = Book::query()
            ->with('category:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->when($availability === 'available', fn ($query) => $query->where('available_copies', '>', 0))
            ->when($availability === 'unavailable', fn ($query) => $query->where('available_copies', '=', 0))
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Book $book): array => [
                'id' => $book->id,
                'category_id' => $book->category_id,
                'category_name' => $book->category?->name,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'published_year' => $book->published_year,
                'shelf_location' => $book->shelf_location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image_url' => $book->coverImageUrl(),
            ]);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Books/Index', [
            'books' => $books,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'availability' => $availability,
            ],
        ]);
    }

    /**
     * Show the form for creating a new book.
     */
    public function create(): Response
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('Books/Create', [
            'categories' => $categories,
        ]);
    }

    /**
     * Store a newly created book in storage.
     */
    public function store(StoreBookRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        unset($validated['cover_image']);

        $coverPath = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('books', 'public')
            : null;

        $book = Book::create([
            ...$validated,
            'cover_image' => $coverPath,
            'available_copies' => (int) $validated['total_copies'],
        ]);

        ActivityLog::record(
            actor: $request->user(),
            action: 'created',
            subjectType: 'Book',
            subjectId: $book->id,
            subjectLabel: $book->title,
            description: sprintf('Added book "%s" (ISBN %s, %d copies).', $book->title, $book->isbn, $book->total_copies),
            metadata: ['isbn' => $book->isbn, 'total_copies' => $book->total_copies],
        );

        return redirect()->route('books.show', $book)->with('success', 'Book added to the catalog.');
    }

    /**
     * Display the specified book and its borrowing history.
     */
    public function show(Book $book): Response
    {
        $book->load('category:id,name');

        $borrowings = $book->borrowings()
            ->with('member:id,name,member_code,email')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Borrowing $borrowing): array => [
                'id' => $borrowing->id,
                'member_name' => $borrowing->member?->name ?? 'Unknown Member',
                'member_code' => $borrowing->member?->member_code ?? '',
                'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                'due_at' => $borrowing->due_at->toDateString(),
                'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                'return_proof_url' => $borrowing->returnProofUrl(),
                'return_notes' => $borrowing->return_notes,
                'returned_at' => $borrowing->returned_at?->toDateString(),
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
                'notes' => $borrowing->notes,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
            ]);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $reviews = $book->reviews()
            ->with('member:id,name,member_code')
            ->latest('id')
            ->get()
            ->map(fn (BookReview $review): array => [
                'id' => $review->id,
                'member_name' => $review->member?->name ?? 'Member',
                'member_code' => $review->member?->member_code ?? '',
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toDateString() ?? '',
            ]);

        $waitingReservationsCount = $book->reservations()
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->count();

        return Inertia::render('Books/Show', [
            'book' => [
                'id' => $book->id,
                'category_id' => $book->category_id,
                'category_name' => $book->category?->name,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'published_year' => $book->published_year,
                'shelf_location' => $book->shelf_location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'borrowed_copies' => max(0, $book->total_copies - $book->available_copies),
                'description' => $book->description,
                'cover_image_url' => $book->coverImageUrl(),
                'created_at' => $book->created_at?->toDateString(),
            ],
            'borrowings' => $borrowings,
            'categories' => $categories,
            'reviews' => $reviews,
            'ratingSummary' => [
                'average' => $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null,
                'count' => $reviews->count(),
            ],
            'waitingReservationsCount' => $waitingReservationsCount,
        ]);
    }

    /**
     * Update the specified book in storage.
     */
    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $validated = $request->validated();
        $removeCover = $request->boolean('remove_cover_image');
        unset($validated['cover_image'], $validated['remove_cover_image']);

        DB::transaction(function () use ($request, $book, $validated, $removeCover): void {
            $lockedBook = Book::lockForUpdate()->findOrFail($book->id);
            $activeBorrowings = $lockedBook->borrowings()
                ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                ->count();

            $coverPath = $lockedBook->cover_image;

            if ($request->hasFile('cover_image')) {
                if ($coverPath) {
                    Storage::disk('public')->delete($coverPath);
                }

                $coverPath = $request->file('cover_image')->store('books', 'public');
            } elseif ($removeCover && $coverPath) {
                Storage::disk('public')->delete($coverPath);
                $coverPath = null;
            }

            $lockedBook->update([
                ...$validated,
                'cover_image' => $coverPath,
                'available_copies' => max(0, (int) $validated['total_copies'] - $activeBorrowings),
            ]);
        });

        $book->refresh();

        ActivityLog::record(
            actor: $request->user(),
            action: 'updated',
            subjectType: 'Book',
            subjectId: $book->id,
            subjectLabel: $book->title,
            description: sprintf('Updated book "%s" (%d/%d copies available).', $book->title, $book->available_copies, $book->total_copies),
            metadata: ['isbn' => $book->isbn, 'total_copies' => $book->total_copies, 'available_copies' => $book->available_copies],
        );

        app(DueDateReminderService::class)->notifyNextWaitlistedMember($book);

        $referer = (string) $request->headers->get('referer');

        if (str_contains($referer, '/books/'.$book->id)) {
            return redirect()->route('books.show', $book)->with('success', 'Book updated successfully.');
        }

        return redirect()->route('books.index')->with('success', 'Book updated successfully.');
    }

    /**
     * Remove the specified book from storage.
     */
    public function destroy(Request $request, Book $book): RedirectResponse
    {
        $hasActiveBorrowings = $book->borrowings()
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->exists();

        if ($hasActiveBorrowings) {
            return redirect()->route('books.index')->with('error', 'Cannot delete a book with active borrowings.');
        }

        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $bookId = $book->id;
        $bookTitle = $book->title;
        $bookIsbn = $book->isbn;

        $book->delete();

        ActivityLog::record(
            actor: $request->user(),
            action: 'deleted',
            subjectType: 'Book',
            subjectId: $bookId,
            subjectLabel: $bookTitle,
            description: sprintf('Deleted book "%s" (ISBN %s).', $bookTitle, $bookIsbn),
            metadata: ['isbn' => $bookIsbn],
        );

        return redirect()->route('books.index')->with('success', 'Book removed from the catalog.');
    }

    /**
     * Download a styled Excel (.xlsx) template (or CSV via ?format=csv) for bulk book imports.
     */
    public function importTemplate(Request $request, BookImportSpreadsheetService $spreadsheets): HttpResponse|StreamedResponse
    {
        if (strtolower((string) $request->query('format', 'xlsx')) === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="books-import-template.csv"',
            ];

            return response()->stream(function (): void {
                $output = fopen('php://output', 'w');
                if ($output === false) {
                    return;
                }

                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, BookImportSpreadsheetService::COLUMNS);
                fputcsv($output, ['9780134494166', 'Clean Architecture', 'Robert C. Martin', 'Computer Science', 'Pearson', '2017', 'CS-205', '4', 'A craftsman guide to software structure and design.']);
                fclose($output);
            }, 200, $headers);
        }

        return response($spreadsheets->generateTemplateBinary(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="books-import-template.xlsx"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Bulk import books from an Excel (.xlsx) or CSV upload.
     */
    public function importCsv(Request $request, BookImportSpreadsheetService $spreadsheets): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $uploadedFile = $request->file('file');
        $path = $uploadedFile?->getRealPath();
        if (! $uploadedFile || ! $path) {
            return back()->with('error', 'Could not read the uploaded spreadsheet file.');
        }

        try {
            $parsed = $spreadsheets->parseUploadedFile(
                $path,
                strtolower($uploadedFile->getClientOriginalExtension()),
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $headers = $parsed['headers'];
        if ($headers === []) {
            return back()->with('error', 'The uploaded file is empty.');
        }

        foreach (['isbn', 'title', 'author'] as $requiredColumn) {
            if (! in_array($requiredColumn, $headers, true)) {
                return back()->with('error', sprintf('Missing required column "%s".', $requiredColumn));
            }
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($parsed, &$imported, &$skipped): void {
            foreach ($parsed['rows'] as $assoc) {
                $isbn = $assoc['isbn'] ?? '';
                $title = $assoc['title'] ?? '';
                $author = $assoc['author'] ?? '';

                if ($isbn === '' || $title === '' || $author === '' || Book::where('isbn', $isbn)->exists()) {
                    $skipped++;

                    continue;
                }

                $categoryId = null;
                $categoryName = $assoc['category'] ?? '';
                if ($categoryName !== '') {
                    $category = Category::firstOrCreate(
                        ['slug' => Str::slug($categoryName)],
                        ['name' => $categoryName],
                    );
                    $categoryId = $category->id;
                }

                $copies = max(1, (int) ($assoc['total_copies'] ?? 1));
                $year = ($assoc['published_year'] ?? '') !== '' ? (int) $assoc['published_year'] : null;

                Book::create([
                    'category_id' => $categoryId,
                    'isbn' => $isbn,
                    'title' => $title,
                    'author' => $author,
                    'publisher' => ($assoc['publisher'] ?? '') !== '' ? $assoc['publisher'] : null,
                    'published_year' => $year,
                    'shelf_location' => ($assoc['shelf_location'] ?? '') !== '' ? $assoc['shelf_location'] : null,
                    'total_copies' => $copies,
                    'available_copies' => $copies,
                    'description' => ($assoc['description'] ?? '') !== '' ? $assoc['description'] : null,
                ]);

                $imported++;
            }
        });

        ActivityLog::record(
            actor: $request->user(),
            action: 'imported',
            subjectType: 'Book',
            subjectId: null,
            subjectLabel: 'Bulk Spreadsheet Import',
            description: sprintf('Imported %d books via spreadsheet (%d skipped).', $imported, $skipped),
            metadata: ['imported' => $imported, 'skipped' => $skipped],
        );

        return redirect()->route('books.index')->with(
            'success',
            sprintf('Bulk import complete: %d book(s) added%s.', $imported, $skipped > 0 ? ", {$skipped} duplicate/invalid skipped" : ''),
        );
    }
}
