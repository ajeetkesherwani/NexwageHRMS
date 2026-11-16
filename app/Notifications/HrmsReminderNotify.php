<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class HrmsReminderNotify extends Notification
{
    use Queueable;

    public function __construct(private string $message, private ?string $link = null)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'data' => $this->message,
            'link' => $this->link ?: route('hrms.expiry.index'),
        ];
    }
}
