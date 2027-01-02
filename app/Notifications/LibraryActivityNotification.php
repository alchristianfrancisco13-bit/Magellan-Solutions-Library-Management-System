<?php

namespace App\Notifications;

use App\Models\LibrarySetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LibraryActivityNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $message,
        public string $actionUrl,
        public ?int $borrowingId = null,
        public bool $sendEmail = false,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($this->sendEmail && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $settings = LibrarySetting::current();
        $libraryName = (string) ($settings['library_name'] ?? 'Magellan Solutions Library');

        return (new MailMessage)
            ->subject($this->title.' · '.$libraryName)
            ->view('emails.library-activity', [
                'recipientName' => (string) ($notifiable->name ?? 'Member'),
                'type' => $this->type,
                'title' => $this->title,
                'messageText' => $this->message,
                'actionFullUrl' => url($this->actionUrl),
                'librarySettings' => $settings,
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'borrowing_id' => $this->borrowingId,
        ];
    }
}
