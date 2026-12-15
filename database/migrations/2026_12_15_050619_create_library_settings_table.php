<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('library_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('library_name')->default('Magellan Solutions Library');
            $table->string('library_email')->default('library@magellan-solutions.com');
            $table->string('library_phone', 64)->default('+63 (02) 8888-5427');
            $table->string('library_address')->default('Magellan Solutions Library Desk, Manila, Philippines');
            $table->string('library_hours')->default('Mon – Fri, 8:00 AM – 6:00 PM');
            $table->string('currency_symbol', 8)->default('₱');
            $table->decimal('daily_fine_rate', 8, 2)->default(1.00);
            $table->unsignedInteger('max_active_borrowings')->default(3);
            $table->unsignedInteger('default_loan_days')->default(14);
            $table->unsignedInteger('max_renewals')->default(2);
            $table->unsignedInteger('default_renewal_days')->default(7);
            $table->timestamps();
        });

        DB::table('library_settings')->insert([
            'library_name' => 'Magellan Solutions Library',
            'library_email' => 'library@magellan-solutions.com',
            'library_phone' => '+63 (02) 8888-5427',
            'library_address' => 'Magellan Solutions Library Desk, Manila, Philippines',
            'library_hours' => 'Mon – Fri, 8:00 AM – 6:00 PM',
            'currency_symbol' => '₱',
            'daily_fine_rate' => 1.00,
            'max_active_borrowings' => 3,
            'default_loan_days' => 14,
            'max_renewals' => 2,
            'default_renewal_days' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('library_settings');
    }
};
