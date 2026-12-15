<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_members_index_displays_registered_members(): void
    {
        Member::factory()->create(['name' => 'Alice Tester']);

        $response = $this->get('/members');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Index')
                ->has('members.data', 1)
                ->where('members.data.0.name', 'Alice Tester')
            );
    }

    public function test_a_member_can_be_registered_updated_and_deleted(): void
    {
        $createResponse = $this->post('/members', [
            'name' => 'Jane Reader',
            'email' => 'jane.reader@example.com',
            'phone' => '0917-123-4567',
            'address' => '100 Library St',
            'status' => MemberStatus::Active->value,
        ]);

        $createResponse->assertRedirect('/members');

        $member = Member::where('email', 'jane.reader@example.com')->firstOrFail();
        $this->assertNotEmpty($member->member_code);

        $updateResponse = $this->put('/members/'.$member->id, [
            'member_code' => 'LIB-CHANGED',
            'name' => 'Jane Reader-Updated',
            'email' => 'changed@example.com',
            'phone' => '0917-999-8888',
            'address' => '200 Library St',
            'status' => MemberStatus::Suspended->value,
            'joined_at' => now()->subYear()->toDateString(),
        ]);

        $updateResponse->assertRedirect('/members');
        $member->refresh();
        $this->assertSame(MemberStatus::Suspended, $member->status);
        $this->assertSame('Jane Reader', $member->name);
        $this->assertSame('jane.reader@example.com', $member->email);
        $this->assertSame('0917-123-4567', $member->phone);
        $this->assertSame('100 Library St', $member->address);

        $deleteResponse = $this->delete('/members/'.$member->id);
        $deleteResponse->assertRedirect('/members');
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_member_with_active_borrowings_cannot_be_deleted(): void
    {
        $member = Member::factory()->create();
        Borrowing::factory()->create(['member_id' => $member->id]);

        $response = $this->delete('/members/'.$member->id);

        $response->assertRedirect('/members')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    public function test_admin_can_view_book_borrowers_page_and_member_borrowing_history(): void
    {
        $borrower = Member::factory()->create(['name' => 'Elena Reyes']);
        $nonBorrower = Member::factory()->create(['name' => 'Silent Reader']);
        $book = Book::factory()->create(['title' => 'Clean Code']);

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $borrower->id,
            'borrowed_at' => now()->subDays(18)->toDateString(),
            'due_at' => now()->subDays(4)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->get('/borrowers')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Borrowers')
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Elena Reyes')
                ->where('borrowers.data.0.overdue_loans', 1)
                ->where('borrowers.data.0.loans.0.book_title', 'Clean Code')
                ->where('summary.totalBorrowers', 1)
                ->where('summary.overdueBorrowers', 1)
            );

        $this->get('/borrowers?filter=overdue&search=Clean')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Borrowers')
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Elena Reyes')
            );

        $this->get('/members/'.$borrower->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Show')
                ->where('member.name', 'Elena Reyes')
                ->where('summary.totalLoans', 1)
                ->where('summary.overdueLoans', 1)
                ->has('borrowings', 1)
                ->where('borrowings.0.book_title', 'Clean Code')
            );
    }
}
