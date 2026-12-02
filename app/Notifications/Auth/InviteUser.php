<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/**
 * Sent when an administrator creates an account: the user chooses their own
 * password through the reset link, so no password ever travels by mail.
 */
class InviteUser extends Notification
{
    use Queueable;

    /**
     * The token of the password link. When null, the mail makes one; the
     * controller passes one in to show the same link while the mailer is a log.
     */
    public function __construct(private ?string $token = null) {}

    /**
     * @param  mixed  $notifiable
     * @return array<int, string>
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * @param  mixed  $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        $token = $this->token ?? Password::createToken($notifiable);

        return (new MailMessage)
            ->subject(__('notification.auth.invite.mail.subject', ['app' => config('app.name')]))
            ->greeting(__('notification.auth.invite.mail.greeting', ['user' => $notifiable->name]))
            ->line(__('notification.auth.invite.mail.line.0'))
            ->action(__('notification.auth.invite.mail.action'), route('password.reset', ['token' => $token, 'email' => $notifiable->email]))
            ->line(__('notification.auth.invite.mail.line.1', [
                'count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
                'url' => route('password.request'),
            ]))
            ->line(__('notification.auth.invite.mail.line.2'));
    }

    /**
     * @param  mixed  $notifiable
     * @return array<string, mixed>
     */
    public function toArray($notifiable)
    {
        return [];
    }
}
