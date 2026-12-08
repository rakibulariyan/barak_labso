<?php

namespace App\Jobs;

use App\Mail\ReportShareMail;
use App\Models\ReportShare;
use App\Services\ReportShareService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendReportShareEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(
        public int $shareId,
        public string $shareUrl
    ) {
    }

    public function handle(ReportShareService $shareService): void
    {
        $share = ReportShare::with(['labOrder.patient', 'report'])->find($this->shareId);

        if (!$share || !$share->isAccessible()) {
            return;
        }

        $branding = $shareService->getLabBranding();
        $pdfBinary = null;
        $pdfFilename = null;

        if ($share->attach_pdf) {
            $pdfBinary = $shareService->generateConsolidatedPdfBinary($share);
            $pdfFilename = 'Report_' . str_replace('/', '_', $share->labOrder->order_number) . '_V' . $share->report_version . '.pdf';
        }

        Mail::to($share->recipient_contact)->send(
            new ReportShareMail($share, $this->shareUrl, $branding, $pdfBinary, $pdfFilename)
        );

        $share->update([
            'status' => ReportShare::STATUS_EMAIL_SUBMITTED,
            'error_message' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $share = ReportShare::find($this->shareId);
        if ($share) {
            $share->update([
                'status' => ReportShare::STATUS_FAILED,
                'error_message' => $exception ? $exception->getMessage() : 'Email delivery failed.',
            ]);
        }
    }
}
