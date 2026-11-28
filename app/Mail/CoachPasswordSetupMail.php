<?php

namespace App\Mail;

use App\Models\Coach;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CoachPasswordSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Coach $coach,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to Thrive Sports Kenya - Set Up Your Password',
        );
    }

    public function content(): Content
    {
        $setupUrl = rtrim(config('app.frontend_url'), '/')
            . '/reset-password?'
            . http_build_query([
                'token' => $this->token,
                'email' => $this->coach->user->email,
            ]);

        return new Content(
            markdown: 'emails.coaches.password-setup',
            with: [
                'coachName' => $this->coach->firstname,
                'setupUrl' => $setupUrl,
            ],
        );
    }
}
