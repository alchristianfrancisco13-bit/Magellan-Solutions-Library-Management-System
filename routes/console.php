<?php

use App\Services\DueDateReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('library:send-due-reminders', function (DueDateReminderService $service): void {
    $counts = $service->sendAll();

    $this->info(sprintf(
        'Due date reminders sent: %d due-soon, %d overdue.',
        $counts['due_soon'],
        $counts['overdue'],
    ));
})->purpose('Send due-soon and overdue reminders to library borrowers');

Schedule::command('library:send-due-reminders')->dailyAt('08:00');
