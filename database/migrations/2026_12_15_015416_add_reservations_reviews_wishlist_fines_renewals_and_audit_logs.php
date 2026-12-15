<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('book_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 32)->default('waiting')->index();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('book_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['book_id', 'member_id']);
        });

        Schema::create('book_wishlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['book_id', 'member_id']);
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 32)->default('admin');
            $table->string('action', 64)->index();
            $table->string('subject_type', 64)->index();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label');
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::table('borrowings', function (Blueprint $table): void {
            $table->string('renewal_status', 32)->default('none')->after('status');
            $table->date('renewal_requested_due_at')->nullable()->after('renewal_status');
            $table->string('renewal_reason', 255)->nullable()->after('renewal_requested_due_at');
            $table->unsignedInteger('renewal_count')->default(0)->after('renewal_reason');
            $table->timestamp('due_reminder_sent_at')->nullable()->after('renewal_count');
            $table->timestamp('overdue_reminder_sent_at')->nullable()->after('due_reminder_sent_at');
            $table->timestamp('fine_paid_at')->nullable()->after('fine_amount');
            $table->string('fine_payment_method', 64)->nullable()->after('fine_paid_at');
            $table->string('fine_receipt_number', 64)->nullable()->index()->after('fine_payment_method');
            $table->foreignId('fine_recorded_by_user_id')->nullable()->after('fine_receipt_number')->constrained('users')->nullOnDelete();
        });

        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->timestamp('fine_paid_at')->nullable()->after('fine_amount');
            $table->string('fine_receipt_number', 64)->nullable()->after('fine_paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->dropColumn(['fine_paid_at', 'fine_receipt_number']);
        });

        Schema::table('borrowings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('fine_recorded_by_user_id');
            $table->dropColumn([
                'renewal_status',
                'renewal_requested_due_at',
                'renewal_reason',
                'renewal_count',
                'due_reminder_sent_at',
                'overdue_reminder_sent_at',
                'fine_paid_at',
                'fine_payment_method',
                'fine_receipt_number',
            ]);
        });

        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('book_wishlists');
        Schema::dropIfExists('book_reviews');
        Schema::dropIfExists('book_reservations');
    }
};
