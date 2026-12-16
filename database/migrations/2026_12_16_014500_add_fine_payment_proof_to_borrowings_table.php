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
        Schema::table('borrowings', function (Blueprint $table): void {
            $table->string('fine_payment_proof_image')->nullable()->after('fine_payment_method');
            $table->string('fine_payment_reference')->nullable()->after('fine_payment_proof_image');
            $table->timestamp('fine_payment_submitted_at')->nullable()->after('fine_payment_reference');
            $table->text('fine_decline_reason')->nullable()->after('fine_payment_submitted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table): void {
            $table->dropColumn([
                'fine_payment_proof_image',
                'fine_payment_reference',
                'fine_payment_submitted_at',
                'fine_decline_reason',
            ]);
        });
    }
};
