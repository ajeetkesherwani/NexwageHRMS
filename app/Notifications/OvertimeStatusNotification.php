<?php

namespace App\Notifications;

use App\Models\OvertimeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class OvertimeStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public OvertimeRequest $overtime) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $status = ucfirst($this->overtime->status);
        return [
            'data' => "Your overtime request of {$this->overtime->hours} hrs has been {$status}.",
            'link' => url('/timesheet/overtime-requests'),
        ];
    }
}
