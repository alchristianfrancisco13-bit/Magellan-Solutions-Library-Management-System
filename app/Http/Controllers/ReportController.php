<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Services\ReportSpreadsheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Valid report types supported by the admin reports module.
     *
     * @var array<int, string>
     */
    private const array REPORT_TYPES = [
        'borrowings',
        'overdue',
        'inventory',
        'members',
    ];

    /**
     * Display the interactive admin report builder and live preview.
     */
    public function index(Request $request): Response
    {
        $report = $this->buildReportData($request);

        return Inertia::render('Reports/Index', [
            'report' => $report,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Stream or download the currently filtered admin report as a PDF document.
     */
    public function pdf(Request $request): HttpResponse
    {
        $report = $this->buildReportData($request);
        $disposition = (string) $request->string('disposition', 'attachment');

        $logoPath = resource_path('images/magellan-logo-full.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports.pdf', [
            'report' => $report,
            'generatedBy' => $request->user()?->name ?? 'Administrator',
            'generatedAt' => now()->format('M d, Y h:i A'),
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4', 'landscape');

        $filename = sprintf('magellan-%s-report-%s.pdf', $report['type'], now()->format('Y-m-d'));

        if ($disposition === 'inline') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Export the currently filtered admin report as a styled Excel (.xlsx) workbook (or CSV via ?format=csv).
     */
    public function csv(Request $request, ReportSpreadsheetService $spreadsheets): HttpResponse|StreamedResponse
    {
        $report = $this->buildReportData($request);

        if (strtolower((string) $request->query('format', 'xlsx')) === 'csv') {
            $filename = sprintf('magellan-%s-report-%s.csv', $report['type'], now()->format('Y-m-d'));

            return response()->stream(function () use ($report): void {
                $output = fopen('php://output', 'w');
                if ($output === false) {
                    return;
                }

                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $report['columns']);

                foreach ($report['rows'] as $row) {
                    fputcsv($output, $row['cells']);
                }

                fclose($output);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $filename = sprintf('magellan-%s-report-%s.xlsx', $report['type'], now()->format('Y-m-d'));
        $binary = $spreadsheets->generateReportBinary(
            report: $report,
            generatedBy: $request->user()?->name ?? 'Administrator',
            generatedAt: now()->format('M d, Y h:i A'),
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Compile summary KPIs, headers, and rows for the requested report configuration.
     *
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $type = (string) $request->string('type', 'borrowings');
        if (! in_array($type, self::REPORT_TYPES, true)) {
            $type = 'borrowings';
        }

        $status = (string) $request->string('status', 'all');
        $fromDate = trim((string) $request->string('from_date'));
        $toDate = trim((string) $request->string('to_date'));
        $categoryId = $request->integer('category_id') ?: null;

        $filters = [
            'type' => $type,
            'status' => $status,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'category_id' => $categoryId ? (string) $categoryId : '',
        ];

        return match ($type) {
            'overdue' => $this->buildOverdueReport($filters),
            'inventory' => $this->buildInventoryReport($filters),
            'members' => $this->buildMembersReport($filters),
            default => $this->buildBorrowingsReport($filters),
        };
    }

    /**
     * Build Borrowings & Returns report data.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildBorrowingsReport(array $filters): array
    {
        $today = now()->toDateString();
        $status = $filters['status'];
        $categoryId = $filters['category_id'] !== '' ? (int) $filters['category_id'] : null;

        $records = Borrowing::query()
            ->with(['book:id,title,isbn,category_id', 'member:id,name,member_code'])
            ->when($status === 'pending', fn ($q) => $q->where('status', BorrowingStatus::Pending))
            ->when($status === 'borrowed', fn ($q) => $q->where('status', BorrowingStatus::Borrowed))
            ->when($status === 'return_requested', fn ($q) => $q->where('status', BorrowingStatus::ReturnRequested))
            ->when($status === 'returned', fn ($q) => $q->where('status', BorrowingStatus::Returned))
            ->when($status === 'rejected', fn ($q) => $q->where('status', BorrowingStatus::Rejected))
            ->when($status === 'overdue', function ($q) use ($today): void {
                $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->when($filters['from_date'] !== '', fn ($q) => $q->whereDate('borrowed_at', '>=', $filters['from_date']))
            ->when($filters['to_date'] !== '', fn ($q) => $q->whereDate('borrowed_at', '<=', $filters['to_date']))
            ->when($categoryId !== null, function ($q) use ($categoryId): void {
                $q->whereHas('book', fn ($bookQuery) => $bookQuery->where('category_id', $categoryId));
            })
            ->latest('id')
            ->get();

        $rows = $records->map(function (Borrowing $borrowing): array {
            $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);
            $fine = $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount;
            $statusLabel = match (true) {
                $borrowing->status === BorrowingStatus::Pending => 'Pending Approval',
                $borrowing->status === BorrowingStatus::ReturnRequested => 'Return Pending',
                $borrowing->status === BorrowingStatus::Returned => 'Returned',
                $borrowing->status === BorrowingStatus::Rejected => 'Declined',
                $borrowing->isOverdue() => 'Overdue',
                default => 'Borrowed',
            };

            return [
                'id' => $borrowing->id,
                'cells' => [
                    $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                    $borrowing->member?->name ?? $borrowing->member_name ?? 'Unknown Member',
                    $borrowing->member?->member_code ?? '—',
                    $borrowing->borrowed_at->toDateString(),
                    $borrowing->due_at->toDateString(),
                    $borrowing->returned_at?->toDateString() ?? ($borrowing->return_requested_at ? 'Req: '.$borrowing->return_requested_at->toDateString() : '—'),
                    $statusLabel,
                    LibrarySetting::formatMoney($fine),
                ],
                'fine' => $fine,
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
            ];
        })->values()->all();

        $totalFines = round((float) collect($rows)->sum('fine'), 2);
        $activeCount = collect($rows)->whereIn('status', [BorrowingStatus::Borrowed->value, BorrowingStatus::ReturnRequested->value])->count();
        $returnedCount = collect($rows)->where('status', BorrowingStatus::Returned->value)->count();

        return [
            'type' => 'borrowings',
            'title' => 'Borrowings & Returns Report',
            'subtitle' => 'Complete circulation history, due dates, return status, and fines.',
            'filters' => $filters,
            'columns' => ['Book Title', 'Member Name', 'Member ID', 'Borrowed', 'Due Date', 'Returned', 'Status', 'Fine'],
            'rows' => $rows,
            'metrics' => [
                ['label' => 'Total Records', 'value' => (string) count($rows)],
                ['label' => 'Active / Return Pending', 'value' => (string) $activeCount],
                ['label' => 'Confirmed Returns', 'value' => (string) $returnedCount],
                ['label' => 'Total Fines', 'value' => LibrarySetting::formatMoney($totalFines)],
            ],
        ];
    }

    /**
     * Build Overdue & Fines report data.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildOverdueReport(array $filters): array
    {
        $today = now()->toDateString();
        $status = $filters['status'];
        $categoryId = $filters['category_id'] !== '' ? (int) $filters['category_id'] : null;

        $records = Borrowing::query()
            ->with(['book:id,title,isbn,category_id', 'member:id,name,member_code'])
            ->where(function ($query) use ($today): void {
                $query->where(function ($activeOverdue) use ($today): void {
                    $activeOverdue->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                        ->whereDate('due_at', '<', $today);
                })->orWhere(function ($recordedFine): void {
                    $recordedFine->where('status', BorrowingStatus::Returned)
                        ->where('fine_amount', '>', 0);
                });
            })
            ->when($status === 'accruing', function ($q) use ($today): void {
                $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->when($status === 'recorded', function ($q): void {
                $q->where('status', BorrowingStatus::Returned)
                    ->where('fine_amount', '>', 0);
            })
            ->when($filters['from_date'] !== '', fn ($q) => $q->whereDate('due_at', '>=', $filters['from_date']))
            ->when($filters['to_date'] !== '', fn ($q) => $q->whereDate('due_at', '<=', $filters['to_date']))
            ->when($categoryId !== null, function ($q) use ($categoryId): void {
                $q->whereHas('book', fn ($bookQuery) => $bookQuery->where('category_id', $categoryId));
            })
            ->latest('due_at')
            ->get();

        $accruingTotal = 0.00;
        $recordedTotal = 0.00;

        $dailyRate = (float) LibrarySetting::current()['daily_fine_rate'];

        $rows = $records->map(function (Borrowing $borrowing) use (&$accruingTotal, &$recordedTotal, $dailyRate): array {
            $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);
            $fine = $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount;
            $daysLate = $isActive
                ? $borrowing->overdueDays()
                : ($dailyRate > 0 ? (int) round($fine / $dailyRate) : 0);

            if ($isActive) {
                $accruingTotal += $fine;
            } else {
                $recordedTotal += $fine;
            }

            return [
                'id' => $borrowing->id,
                'cells' => [
                    $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                    $borrowing->member?->name ?? $borrowing->member_name ?? 'Unknown Member',
                    $borrowing->member?->member_code ?? '—',
                    $borrowing->due_at->toDateString(),
                    $borrowing->returned_at?->toDateString() ?? ($borrowing->return_requested_at ? 'Req: '.$borrowing->return_requested_at->toDateString() : 'Still Out'),
                    $daysLate.' '.($daysLate === 1 ? 'day' : 'days'),
                    $isActive
                        ? 'Accruing Overdue'
                        : ($borrowing->isFinePaid() ? 'Paid ('.$borrowing->fine_receipt_number.')' : 'Unpaid (Returned)'),
                    LibrarySetting::formatMoney($fine),
                ],
            ];
        })->values()->all();

        return [
            'type' => 'overdue',
            'title' => 'Overdue & Fines Report',
            'subtitle' => 'Summary of currently overdue loans and recorded late return penalties.',
            'filters' => $filters,
            'columns' => ['Book Title', 'Member Name', 'Member ID', 'Due Date', 'Return Date', 'Days Late', 'Fine State', 'Fine Amount'],
            'rows' => $rows,
            'metrics' => [
                ['label' => 'Fine Records', 'value' => (string) count($rows)],
                ['label' => 'Accruing Overdue', 'value' => LibrarySetting::formatMoney($accruingTotal)],
                ['label' => 'Recorded Return Fines', 'value' => LibrarySetting::formatMoney($recordedTotal)],
                ['label' => 'Combined Penalties', 'value' => LibrarySetting::formatMoney($accruingTotal + $recordedTotal)],
            ],
        ];
    }

    /**
     * Build Catalog Inventory report data.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildInventoryReport(array $filters): array
    {
        $status = $filters['status'];
        $categoryId = $filters['category_id'] !== '' ? (int) $filters['category_id'] : null;

        $books = Book::query()
            ->with('category:id,name')
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status === 'available', fn ($q) => $q->where('available_copies', '>', 0))
            ->when($status === 'out_of_stock', fn ($q) => $q->where('available_copies', '<=', 0))
            ->orderBy('title')
            ->get();

        $totalCopies = (int) $books->sum('total_copies');
        $availableCopies = (int) $books->sum('available_copies');
        $checkedOut = max(0, $totalCopies - $availableCopies);

        $rows = $books->map(function (Book $book): array {
            $borrowed = max(0, $book->total_copies - $book->available_copies);

            return [
                'id' => $book->id,
                'cells' => [
                    $book->title,
                    $book->author,
                    $book->category?->name ?? 'General',
                    $book->isbn,
                    $book->shelf_location ?? '—',
                    (string) $book->total_copies,
                    (string) $book->available_copies,
                    (string) $borrowed,
                ],
            ];
        })->values()->all();

        return [
            'type' => 'inventory',
            'title' => 'Catalog Inventory Report',
            'subtitle' => 'Holdings breakdown across categories, shelf locations, and copy availability.',
            'filters' => $filters,
            'columns' => ['Title', 'Author', 'Category', 'ISBN', 'Shelf', 'Total Copies', 'Available', 'Checked Out'],
            'rows' => $rows,
            'metrics' => [
                ['label' => 'Catalog Titles', 'value' => (string) $books->count()],
                ['label' => 'Total Copies', 'value' => (string) $totalCopies],
                ['label' => 'Available Copies', 'value' => (string) $availableCopies],
                ['label' => 'Checked Out', 'value' => (string) $checkedOut],
            ],
        ];
    }

    /**
     * Build Library Members Activity report data.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function buildMembersReport(array $filters): array
    {
        $status = $filters['status'];
        $today = now()->toDateString();

        $members = Member::query()
            ->when($status === 'active', fn ($q) => $q->where('status', MemberStatus::Active))
            ->when($status === 'suspended', fn ($q) => $q->where('status', MemberStatus::Suspended))
            ->withCount('borrowings')
            ->withCount([
                'borrowings as active_borrowings_count' => fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]),
                'borrowings as overdue_borrowings_count' => fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->whereDate('due_at', '<', $today),
            ])
            ->withSum('borrowings as recorded_fines_sum', 'fine_amount')
            ->orderBy('name')
            ->get();

        $rows = $members->map(fn (Member $member): array => [
            'id' => $member->id,
            'cells' => [
                $member->member_code,
                $member->name,
                $member->email,
                $member->phone ?? '—',
                ucfirst($member->status->value),
                (string) $member->borrowings_count,
                (string) $member->active_borrowings_count,
                LibrarySetting::formatMoney($member->recorded_fines_sum ?? 0),
            ],
        ])->values()->all();

        $activeMembers = $members->where('status', MemberStatus::Active)->count();
        $suspendedMembers = $members->where('status', MemberStatus::Suspended)->count();
        $totalOverdue = (int) $members->sum('overdue_borrowings_count');

        return [
            'type' => 'members',
            'title' => 'Library Members Report',
            'subtitle' => 'Directory overview of member standings, total loans, and recorded fines.',
            'filters' => $filters,
            'columns' => ['Member ID', 'Name', 'Email', 'Phone', 'Status', 'Total Loans', 'Active Loans', 'Recorded Fines'],
            'rows' => $rows,
            'metrics' => [
                ['label' => 'Total Members', 'value' => (string) $members->count()],
                ['label' => 'Active Members', 'value' => (string) $activeMembers],
                ['label' => 'Suspended Members', 'value' => (string) $suspendedMembers],
                ['label' => 'Open Overdue Loans', 'value' => (string) $totalOverdue],
            ],
        ];
    }
}
