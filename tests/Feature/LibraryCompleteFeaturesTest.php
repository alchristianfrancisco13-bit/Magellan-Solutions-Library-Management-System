<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LibraryCompleteFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_showcase_is_accessible_without_login(): void
    {
        Book::factory()->create(['title' => 'Domain-Driven Design']);

        $this->get('/')
            ->assertRedirect('/login');

        $this->get('/explore')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Welcome')
                ->has('featuredBooks', 1)
                ->where('featuredBooks.0.title', 'Domain-Driven Design')
                ->where('stats.titles', 1)
            );
    }

    public function test_user_can_request_and_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reader@example.com',
            'password' => 'old-password-123',
        ]);

        $this->get('/forgot-password')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page->component('Auth/ForgotPassword'));

        $this->post('/forgot-password', ['email' => 'reader@example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email=reader@example.com')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Auth/ResetPassword')
                ->where('email', 'reader@example.com')
                ->where('token', $token)
            );

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reader@example.com',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_client_can_cancel_own_pending_borrow_request_only(): void
    {
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $otherMember = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 3, 'available_copies' => 3]);

        $pending = Borrowing::create([
            'book_id' => $book->id,
            'book_title' => $book->title,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            'status' => BorrowingStatus::Pending,
        ]);

        $activeLoan = Borrowing::create([
            'book_id' => $book->id,
            'book_title' => $book->title,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $someoneElses = Borrowing::create([
            'book_id' => $book->id,
            'book_title' => $book->title,
            'member_id' => $otherMember->id,
            'member_name' => $otherMember->name,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            'status' => BorrowingStatus::Pending,
        ]);

        $this->actingAs($client);

        $this->patch("/client/borrowings/{$someoneElses->id}/cancel")
            ->assertForbidden();

        $this->patch("/client/borrowings/{$activeLoan->id}/cancel")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->patch("/client/borrowings/{$pending->id}/cancel")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BorrowingStatus::Cancelled, $pending->fresh()->status);

        $this->get('/client/borrowings?status=cancelled')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Borrowings')
                ->has('borrowings.data', 1)
                ->where('borrowings.data.0.status', 'cancelled')
            );
    }

    public function test_admin_can_update_library_settings_and_currency_propagates(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        $this->actingAs($client)
            ->get('/settings')
            ->assertForbidden();

        $this->actingAs($admin);

        $this->get('/settings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Settings/Index')
                ->where('settings.currency_symbol', '₱')
            );

        $this->put('/settings', [
            'library_name' => 'Magellan Central Library',
            'library_email' => 'desk@magellan.local',
            'library_phone' => '+63 917 555 0100',
            'library_address' => 'Cebu City',
            'library_hours' => 'Mon-Fri 9:00 AM - 6:00 PM',
            'currency_symbol' => '$',
            'daily_fine_rate' => 2.50,
            'max_active_borrowings' => 5,
            'default_loan_days' => 5,
            'max_renewals' => 3,
            'default_renewal_days' => 10,
        ])->assertSessionHasErrors('default_loan_days');

        $this->put('/settings', [
            'library_name' => 'Magellan Central Library',
            'library_email' => 'desk@magellan.local',
            'library_phone' => '+63 917 555 0100',
            'library_address' => 'Cebu City',
            'library_hours' => 'Mon-Fri 9:00 AM - 6:00 PM',
            'currency_symbol' => '$',
            'daily_fine_rate' => 2.50,
            'max_active_borrowings' => 5,
            'default_loan_days' => 3,
            'max_renewals' => 3,
            'default_renewal_days' => 10,
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $current = LibrarySetting::current();
        $this->assertSame('$', $current['currency_symbol']);
        $this->assertSame(2.50, $current['daily_fine_rate']);
        $this->assertSame(5, $current['max_active_borrowings']);

        $overdue = Borrowing::create([
            'book_id' => $book->id,
            'book_title' => $book->title,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(2)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->assertSame(5.00, $overdue->calculateFine());
        $this->assertSame('$5.00', LibrarySetting::formatMoney($overdue->calculateFine()));
    }

    public function test_admin_can_manage_waitlist_queue(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 1]);

        $waiting = BookReservation::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'user_id' => $client->id,
            'status' => ReservationStatus::Waiting,
        ]);

        $this->actingAs($client)
            ->get('/reservations')
            ->assertForbidden();

        $this->actingAs($admin);

        $this->get('/reservations')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Borrowings/Reservations')
                ->has('reservations.data', 1)
                ->where('summary.waitingCount', 1)
            );

        $this->post("/reservations/{$waiting->id}/notify")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Notified, $waiting->fresh()->status);
        $this->assertNotNull($waiting->fresh()->notified_at);
        $this->assertSame(1, $client->unreadNotifications()->count());

        $this->patch("/reservations/{$waiting->id}/cancel")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Cancelled, $waiting->fresh()->status);
    }

    public function test_admin_can_import_books_csv_and_export_report_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        Book::factory()->create([
            'isbn' => '9780000000001',
            'title' => 'Existing Catalog Book',
        ]);

        $this->actingAs($client)
            ->post('/books/import')
            ->assertForbidden();

        $this->actingAs($client)
            ->get('/reports/csv')
            ->assertForbidden();

        $this->actingAs($admin);

        $templateResponse = $this->get('/books/import-template');
        $templateResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $templateResponse->headers->get('content-type'),
        );

        $xlsxBinary = $templateResponse->getContent();
        $this->assertIsString($xlsxBinary);
        $this->assertNotSame('', $xlsxBinary);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'test_books_tpl_');
        $this->assertNotFalse($tmpXlsx);
        file_put_contents($tmpXlsx, $xlsxBinary);

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheet1Xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $stylesXml = $zip->getFromName('xl/styles.xml');
        $this->assertIsString($sheet1Xml);
        $this->assertIsString($stylesXml);
        $this->assertStringContainsString('Clean Architecture', $sheet1Xml);
        $this->assertStringContainsString('9780134494166', $sheet1Xml);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            $entryXml = $zip->getFromIndex($i);
            $this->assertIsString($entryXml, "Failed reading zip entry {$entryName}");
            $this->assertNotFalse(simplexml_load_string($entryXml), "Malformed XML in {$entryName}");
        }
        $zip->close();
        @unlink($tmpXlsx);

        $csvTemplateResponse = $this->get('/books/import-template?format=csv');
        $csvTemplateResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvTemplateResponse->headers->get('content-type'));

        $csvContent = implode("\n", [
            'isbn,title,author,category,publisher,published_year,shelf_location,total_copies,description',
            '9780000000001,Duplicate Should Skip,Author One,Engineering,Press,2024,E-01,2,Skipped duplicate',
            '9780134757599,Refactoring,Martin Fowler,Software Engineering,Addison-Wesley,2018,SE-102,4,Improving the design of existing code.',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('books.csv', $csvContent);

        $this->post('/books/import', ['file' => $csvFile])
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'isbn' => '9780134757599',
            'title' => 'Refactoring',
            'author' => 'Martin Fowler',
            'total_copies' => 4,
            'available_copies' => 4,
        ]);

        $this->assertSame(1, Book::where('isbn', '9780000000001')->count());

        // Uploading the styled .xlsx template imports Clean Architecture (9780134494166) and skips existing Refactoring (9780134757599)
        $xlsxFile = UploadedFile::fake()->createWithContent('books-import-template.xlsx', $xlsxBinary);

        $this->post('/books/import', ['file' => $xlsxFile])
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('books', [
            'isbn' => '9780134494166',
            'title' => 'Clean Architecture',
            'author' => 'Robert C. Martin',
            'published_year' => 2017,
            'total_copies' => 4,
            'available_copies' => 4,
        ]);
        $this->assertSame(1, Book::where('isbn', '9780134757599')->count());

        $exportResponse = $this->get('/reports/csv?type=inventory');
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('content-type'),
        );

        $reportBinary = $exportResponse->getContent();
        $this->assertIsString($reportBinary);
        $this->assertNotSame('', $reportBinary);

        $tmpReport = tempnam(sys_get_temp_dir(), 'test_report_xlsx_');
        $this->assertNotFalse($tmpReport);
        file_put_contents($tmpReport, $reportBinary);

        $reportZip = new \ZipArchive;
        $this->assertTrue($reportZip->open($tmpReport) === true);
        $reportSheetXml = $reportZip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertIsString($reportSheetXml);
        $this->assertStringContainsString('CATALOG INVENTORY REPORT', $reportSheetXml);
        $this->assertStringContainsString('Refactoring', $reportSheetXml);
        $this->assertStringContainsString('Existing Catalog Book', $reportSheetXml);

        for ($i = 0; $i < $reportZip->numFiles; $i++) {
            $entryName = $reportZip->getNameIndex($i);
            $entryXml = $reportZip->getFromIndex($i);
            $this->assertIsString($entryXml, "Failed reading zip entry {$entryName}");
            $this->assertNotFalse(simplexml_load_string($entryXml), "Malformed XML in {$entryName}");
        }
        $reportZip->close();
        @unlink($tmpReport);

        $borrowingsExport = $this->get('/reports/csv?type=borrowings');
        $borrowingsExport->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $borrowingsExport->headers->get('content-type'),
        );

        $csvExportResponse = $this->get('/reports/csv?type=inventory&format=csv');
        $csvExportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvExportResponse->headers->get('content-type'));
        $streamed = $csvExportResponse->streamedContent();
        $this->assertStringContainsString('Refactoring', $streamed);
        $this->assertStringContainsString('Existing Catalog Book', $streamed);
    }

    public function test_admin_dashboard_receives_analytics_props(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => 'Popular Book']);
        $member = Member::factory()->create(['name' => 'Frequent Reader']);

        Borrowing::create([
            'book_id' => $book->id,
            'book_title' => $book->title,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Dashboard')
                ->has('monthlyTrend', 6)
                ->has('topBooks', 1)
                ->where('topBooks.0.title', 'Popular Book')
                ->has('topBorrowers', 1)
                ->where('topBorrowers.0.name', 'Frequent Reader')
            );
    }
}
