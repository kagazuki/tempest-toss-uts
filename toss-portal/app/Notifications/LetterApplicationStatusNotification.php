<?php

namespace App\Notifications;

use App\Models\LetterApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LetterApplicationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly LetterApplication $application,
        private readonly string $note
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'application_id' => $this->application->id,
            'application_number' => $this->application->application_number,
            'letter_code' => $this->application->letterType->code,
            'status' => $this->application->status,
            'note' => $this->note,
        ];
    }
}
