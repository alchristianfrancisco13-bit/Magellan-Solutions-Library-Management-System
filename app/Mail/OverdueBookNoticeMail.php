<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OverdueBookNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $librarySettings
     */
    public function __construct(
        public readonly string $recipientName,
        public readonly string $bookTitle,
        public readonly ?string $bookAuthor,
        public readonly ?string $bookIsbn,
        public readonly string $dueDate,
        public readonly int $overdueDays,
        public readonly string $formattedFine,
        public readonly string $formattedDailyRate,
        public readonly string $finesUrl,
        public readonly array $librarySettings = [],
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $libraryName = (string) ($this->librarySettings['library_name'] ?? 'Magellan Solutions Library');
        $dayLabel = $this->overdueDays === 1 ? 'day' : 'days';

        return new Envelope(
            subject: sprintf(
                'Overdue Book Notice: "%s" (%d %s overdue) · %s',
                $this->bookTitle,
                $this->overdueDays,
                $dayLabel,
                $libraryName,
            ),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.overdue-notice',
        );
    }
}
