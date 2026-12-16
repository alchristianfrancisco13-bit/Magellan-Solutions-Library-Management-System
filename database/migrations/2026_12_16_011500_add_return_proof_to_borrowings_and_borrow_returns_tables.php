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
            $table->string('return_proof_image')->nullable()->after('return_requested_at');
            $table->text('return_notes')->nullable()->after('return_proof_image');
        });

        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->string('return_proof_image')->nullable()->after('return_requested_at');
            $table->text('return_notes')->nullable()->after('return_proof_image');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table): void {
            $table->dropColumn(['return_proof_image', 'return_notes']);
        });

        Schema::table('borrow_returns', function (Blueprint $table): void {
            $table->dropColumn(['return_proof_image', 'return_notes']);
        });
    }
};
