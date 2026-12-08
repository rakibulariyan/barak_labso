<?php

namespace App\Mail;

use App\Models\ReportShare;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReportShareMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public ReportShare $share,
        public string $shareUrl,
        public array $branding,
        public ?string $pdfBinary = null,
        public ?string $pdfFilename = null
    ) {
    }

    public function envelope(): Envelope
    {
        $labName = $this->branding['name'] ?? config('app.name', 'Laboratory');

        return new Envelope(
            subject: "Your Laboratory Report Is Ready | {$labName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.report_share',
        );
    }

    public function attachments(): array
    {
        if ($this->pdfBinary === null || !$this->share->attach_pdf) {
            return [];
        }

        $filename = $this->pdfFilename ?: ('Report_' . str_replace('/', '_', $this->share->labOrder->order_number) . '_V' . $this->share->report_version . '.pdf');

        return [
            Attachment::fromData(fn () => $this->pdfBinary, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
