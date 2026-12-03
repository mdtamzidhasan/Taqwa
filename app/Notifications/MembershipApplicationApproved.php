<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipApplicationApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected string $memberCode)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your membership application has been approved'))
            ->greeting(__('Congratulations, :name!', ['name' => $notifiable->name]))
            ->line(__('Your membership application has been approved.'))
            ->line(__('Your member code is: :code', ['code' => $this->memberCode]))
            ->line(__('You can now log in using your phone or email and the password you set during application.'))
            ->action(__('Log In'), route('login'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'member_code' => $this->memberCode,
            'message' => __('Your membership application has been approved.'),
        ];
    }
}
