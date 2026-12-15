<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_cannot_access_admin_report_routes(): void
    {
        $client = User::factory()->create();
        Member::factory()->create(['user_id' => $client->id]);

        $this->actingAs($client);

        $this->get('/reports')->assertForbidden();
        $this->get('/reports/pdf')->assertForbidden();
    }

    public function test_admin_can_view_reports_across_all_types_and_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Engineering']);
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'Clean Code',
            'total_copies' => 4,
            'available_copies' => 3,
        ]);
        $member = Member::factory()->create(['name' => 'Elena Reyes']);

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
            'fine_amount' => 0,
        ]);

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(12)->toDateString(),
            'due_at' => now()->subDays(4)->toDateString(),
            'returned_at' => now()->subDay()->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 3.00,
        ]);

        $this->actingAs($admin);

        $this->get('/reports?type=borrowings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Reports/Index')
                ->where('report.type', 'borrowings')
                ->has('report.rows', 2)
            );

        $this->get('/reports?type=overdue')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Reports/Index')
                ->where('report.type', 'overdue')
                ->has('report.rows', 2)
            );

        $this->get('/reports?type=inventory&category_id='.$category->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Reports/Index')
                ->where('report.type', 'inventory')
                ->has('report.rows', 1)
                ->where('report.rows.0.cells.0', 'Clean Code')
            );

        $this->get('/reports?type=members')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Reports/Index')
                ->where('report.type', 'members')
                ->has('report.rows', 1)
                ->where('report.rows.0.cells.1', 'Elena Reyes')
            );
    }

    public function test_admin_can_download_and_preview_pdf_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => 'Domain-Driven Design']);
        $member = Member::factory()->create(['name' => 'Marco Santos']);

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(2)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->actingAs($admin);

        foreach (['borrowings', 'overdue', 'inventory', 'members'] as $type) {
            $response = $this->get('/reports/pdf?type='.$type);

            $response->assertStatus(200);
            $response->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $inlineResponse = $this->get('/reports/pdf?type=borrowings&disposition=inline');
        $inlineResponse->assertStatus(200);
        $inlineResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'inline',
            (string) $inlineResponse->headers->get('content-disposition'),
        );
    }
}
