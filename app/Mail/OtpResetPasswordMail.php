<?php

namespace App\Mail;

use App\Models\Pengguna;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Pengguna $pengguna,
        public readonly string $otpCode,
        public readonly int $ttlMinutes = 10
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Pangrango Space] Kode OTP Reset Password Anda',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-reset-password',
        );
    }
}
