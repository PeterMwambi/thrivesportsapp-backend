<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as ResetPwd;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPassword extends ResetPwd
{
    /**
     * Build the password-reset email.
     */
    public function toMail($notifiable): MailMessage
    {
        $resetUrl = $this->resetUrl($notifiable);

        $expiration = config(
            'auth.passwords.' . config('auth.defaults.passwords') . '.expire',
            60
        );

        return (new MailMessage)
            ->subject('Reset your Thrive Sports Kenya password')
            ->view('emails.auth.password-reset', [
                'user' => $notifiable,
                'actionUrl' => $resetUrl,
                'expiration' => $expiration,
            ])
            ->text('emails.auth.password-reset-text', [
                'user' => $notifiable,
                'actionUrl' => $resetUrl,
                'expiration' => $expiration,
            ]);
    }
}
