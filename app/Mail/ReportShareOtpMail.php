<?php

namespace App\Mail;

use App\Models\ReportShare;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportShareOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReportShare $share,
        public string $otpCode,
        public array $branding
    ) {
    }

    public function envelope(): Envelope
    {
        $labName = $this->branding['name'] ?? config('app.name', 'Laboratory');

        return new Envelope(
            subject: "Verification Code for Your Laboratory Report | {$labName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.report_share_otp',
        );
    }
}
