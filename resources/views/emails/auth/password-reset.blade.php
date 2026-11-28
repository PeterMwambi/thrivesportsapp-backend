@extends('emails.layout')

@section('title', 'Reset your password')

@section('content')
    <h2 class="email-title">
        Reset your password
    </h2>

    <p class="email-text">
        Hello {{ $user->name }},
    </p>

    <p class="email-text">
        We received a request to reset the password associated with your
        Thrive Sports Kenya account.
    </p>

    <p class="email-text">
        Click the button below to choose a new password and regain access
        to your account.
    </p>

    <table role="presentation" width="100%">
        <tr>
            <td style="padding: 8px 0 18px;">
                <a href="{{ $actionUrl }}" target="_blank" class="email-button">
                    Reset my password
                </a>
            </td>
        </tr>
    </table>

    <p class="email-text" style="font-size: 12px;">
        If the button doesn't work, copy and paste this link into your
        browser:
    </p>

    <p style="margin: 0 0 18px; font-size: 12px; line-height: 1.6;">
        <a href="{{ $actionUrl }}" class="email-link">
            {{ $actionUrl }}
        </a>
    </p>

    <div class="email-note">
        <strong>Security reminder</strong><br>

        This password-reset link expires in {{ $expiration }} minutes.

        If you did not request a password reset, you can safely ignore
        this email. Your password will remain unchanged.
    </div>
@endsection
