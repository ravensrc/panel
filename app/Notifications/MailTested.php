<?php

namespace ravensrc\Notifications;

use ravensrc\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class MailTested extends Notification
{
    public function __construct(private User $user)
    {
    }

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage())
            ->subject('RavenSRC Panel Test Message')
            ->greeting('Hello ' . $this->user->name . '!')
            ->line('This is a test of the RavenSRC Panel mail system. You\'re good to go!');
    }
}
