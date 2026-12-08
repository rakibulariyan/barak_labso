<?php

namespace App\Services;

use App\Jobs\SendReportShareEmailJob;
use App\Models\LabOrder;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReportShareService
{
    public function getLabBranding(): array
    {
        $labName = Setting::get('lab_name') ?: Setting::get('site_title') ?: config('app.name', 'Laboratory');
        $labPhone = Setting::get('lab_phone') ?: Setting::get('lab_emergency_phone') ?: '';
        $labEmail = Setting::get('lab_email') ?: config('mail.from.address', '');
        $labAddress = Setting::get('lab_address', '');
        $labLogo = Setting::get('report_logo') ?: Setting::get('lab_logo');
        $labWebsite = Setting::get('lab_website', '');
        $labTagline = Setting::get('report_tagline') ?: Setting::get('lab_tagline', '');
        $labRegNumber = Setting::get('lab_reg_number', '');

        return [
            'name' => $labName,
            'phone' => $labPhone,
            'email' => $labEmail,
            'address' => $labAddress,
            'logo' => $labLogo,
            'website' => $labWebsite,
            'tagline' => $labTagline,
            'reg_number' => $labRegNumber,
        ];
    }

    public function validateShareableOrder(LabOrder $order): Report
    {
        if ($order->status !== 'released') {
            abort(422, 'Only verified and released reports can be shared.');
        }

        $report = $order->currentReport()
            ->where('status', 'released')
            ->first();

        if (!$report) {
            abort(422, 'No verified and released report version was found for this request.');
        }

        return $report;
    }

    public function normalizeSelectedTestIds(LabOrder $order, string $scope, ?array $selectedTestIds): ?array
    {
        if ($scope !== 'selected') {
            return null;
        }

        $eligible = ReportRenderingService::getEligibleOrderTests($order, $selectedTestIds ?? []);

        return $eligible->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function buildWhatsAppMessage(LabOrder $order, Report $report, string $secureUrl): string
    {
        $branding = $this->getLabBranding();
        $patientName = $order->patient ? $order->patient->name : 'Valued Patient';
        $reportDate = ($report->released_at ?? $report->verified_at ?? $report->created_at ?? now())->format('d M Y, h:i A');
        $labName = $branding['name'];
        $labPhone = $branding['phone'] ?: 'our laboratory desk';

        return implode("\n", [
            "Dear {$patientName},",
            '',
            'Your laboratory test report is ready and has been verified.',
            '',
            "Test Request ID: {$order->order_number}",
            "Report Date: {$reportDate}",
            '',
            'View or download your report securely:',
            $secureUrl,
            '',
            "Thank you for choosing {$labName}.",
            '',
            "For assistance, please contact us at {$labPhone}.",
            '',
            'Regards,',
            $labName,
            'Laboratory Team',
            '',
            'This is a confidential medical communication intended only for the authorized recipient.',
        ]);
    }

    public function buildEmailMessage(LabOrder $order, Report $report): array
    {
        $branding = $this->getLabBranding();
        $patientName = $order->patient ? $order->patient->name : 'Valued Patient';
        $reportDate = ($report->released_at ?? $report->verified_at ?? $report->created_at ?? now())->format('d M Y, h:i A');
        $labName = $branding['name'];
        $labPhone = $branding['phone'] ?: 'our laboratory desk';
        $labEmail = $branding['email'] ?: 'our support email';

        $subject = "Your Laboratory Report Is Ready | {$labName}";
        $body = implode("\n", [
            "Dear {$patientName},",
            '',
            'Your laboratory test report has been completed and verified by our laboratory team.',
            '',
            "Test Request ID: {$order->order_number}",
            "Report Date: {$reportDate}",
            '',
            'You can securely view or download your laboratory report using the link below.',
            '',
            '[View & Download Report]',
            '',
            "Thank you for trusting {$labName} with your healthcare needs.",
            '',
            "For any assistance, please contact {$labPhone} or {$labEmail}.",
            '',
            'Warm regards,',
            'Laboratory Team',
            $labName,
            '',
            'Confidentiality Notice: This communication contains confidential medical information intended exclusively for the authorized recipient.',
        ]);

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    public function createShareRecord(
        LabOrder $order,
        Report $report,
        string $channel,
        string $recipient,
        string $scope,
        ?array $selectedOrderTestIds,
        bool $attachPdf,
        ?string $customMessage,
        int $userId
    ): array {
        $rawToken = bin2hex(random_bytes(32));
        $expiryHours = max(1, (int) (Setting::get('report_share_expiry_hours', 168)));

        $share = ReportShare::create([
            'lab_order_id' => $order->id,
            'report_id' => $report->id,
            'report_version' => $report->version,
            'shared_by' => $userId,
            'channel' => $channel,
            'recipient_contact' => trim($recipient),
            'recipient_masked' => ReportShare::maskContact($recipient, $channel),
            'scope' => $scope,
            'selected_order_test_ids' => $selectedOrderTestIds,
            'attach_pdf' => $attachPdf,
            'custom_message' => $customMessage ? strip_tags(trim($customMessage)) : null,
            'token_hash' => ReportShare::hashToken($rawToken),
            'status' => ReportShare::STATUS_LINK_GENERATED,
            'consent_confirmed_at' => now(),
            'recipient_confirmed_at' => now(),
            'expires_at' => now()->addHours($expiryHours),
        ]);

        $shareUrl = route('shared-reports.show', ['token' => $rawToken]);

        return [
            'share' => $share,
            'raw_token' => $rawToken,
            'share_url' => $shareUrl,
        ];
    }

    public function hasWhatsAppCloudApi(): bool
    {
        $token = Setting::get('whatsapp_cloud_token') ?: config('services.whatsapp.token');
        $phoneId = Setting::get('whatsapp_phone_number_id') ?: config('services.whatsapp.phone_number_id');

        return !empty($token) && !empty($phoneId);
    }

    public function buildWhatsAppClickToChatUrl(string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 10) {
            $defaultCountryCode = preg_replace('/\D+/', '', (string) Setting::get('default_country_code', '91')) ?: '91';
            $digits = $defaultCountryCode . $digits;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    public function dispatchWhatsAppCloudApi(ReportShare $share, string $shareUrl, string $message): array
    {
        if (Setting::get('notifications_whatsapp_enabled', '1') === '0') {
            $share->update([
                'status' => ReportShare::STATUS_FAILED,
                'error_message' => 'WhatsApp notification channel is disabled in system settings.',
            ]);
            return ['success' => false, 'error' => 'WhatsApp notification channel is disabled in system settings.'];
        }

        $token = Setting::get('whatsapp_cloud_token') ?: config('services.whatsapp.token');
        $phoneId = Setting::get('whatsapp_phone_number_id') ?: config('services.whatsapp.phone_number_id');
        $apiVersion = config('services.whatsapp.api_version', 'v20.0');
        $templateName = Setting::get('whatsapp_report_template') ?: config('services.whatsapp.template_name', 'lab_report_ready');
        $templateLang = config('services.whatsapp.template_language', 'en');

        $digits = preg_replace('/\D+/', '', $share->recipient_contact);
        if (strlen($digits) === 10) {
            $defaultCountryCode = preg_replace('/\D+/', '', (string) Setting::get('default_country_code', '91')) ?: '91';
            $digits = $defaultCountryCode . $digits;
        }

        $order = $share->labOrder;
        $patientName = $order->patient ? $order->patient->name : 'Patient';

        try {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $digits,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => $templateLang],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $patientName],
                                ['type' => 'text', 'text' => $order->order_number],
                                ['type' => 'text', 'text' => $shareUrl],
                            ],
                        ],
                    ],
                ],
            ];

            $response = Http::withToken($token)
                ->timeout(15)
                ->post("https://graph.facebook.com/{$apiVersion}/{$phoneId}/messages", $payload);

            if ($response->successful()) {
                $messageId = $response->json('messages.0.id');
                $share->update([
                    'status' => ReportShare::STATUS_DELIVERED,
                    'provider_message_id' => $messageId,
                    'error_message' => null,
                ]);

                return ['success' => true, 'message_id' => $messageId];
            }

            $error = $response->json('error.message') ?? ('WhatsApp API error: HTTP ' . $response->status());
            $share->update([
                'status' => ReportShare::STATUS_FAILED,
                'error_message' => $error,
            ]);

            return ['success' => false, 'error' => $error];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Cloud API dispatch failed', [
                'share_id' => $share->id,
                'error' => $e->getMessage(),
            ]);

            $share->update([
                'status' => ReportShare::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function dispatchEmailShare(ReportShare $share, string $shareUrl): void
    {
        if (Setting::get('notifications_email_enabled', '1') === '0') {
            $share->update([
                'status' => ReportShare::STATUS_FAILED,
                'error_message' => 'Email notification channel is disabled in system settings.',
            ]);
            return;
        }

        $share->update(['status' => ReportShare::STATUS_EMAIL_SUBMITTED]);
        SendReportShareEmailJob::dispatch($share->id, $shareUrl);
    }

    public function generateConsolidatedPdfBinary(ReportShare $share): string
    {
        $order = $share->labOrder;
        $report = $share->report;

        $selectedIds = $share->scope === 'selected' ? ($share->selected_order_test_ids ?? []) : null;
        $eligibleOrderTests = ReportRenderingService::getEligibleOrderTests($order, $selectedIds);

        $defaultDigitalFormat = Setting::get('report_default_digital_format', 'letterhead_report');
        $pdf = ReportRenderingService::renderPdf($order, $report, $eligibleOrderTests, $defaultDigitalFormat);

        return $pdf->output();
    }

    /**
     * Generate or retrieve a version-bound, revocable QR access URL for a released report.
     * Returns null if online report access or QR display is disabled.
     */
    public function getOrCreateQrAccessUrl(object $order, ?Report $report = null): ?string
    {
        if (!$order instanceof LabOrder) {
            return null;
        }

        if (Setting::get('report_show_qr_code', '1') !== '1') {
            return null;
        }

        if (Setting::get('report_online_access_enabled', '1') !== '1') {
            return null;
        }

        if (empty($order->id) || $order->status !== 'released' || !$report || empty($report->id) || $report->status !== 'released') {
            return null;
        }

        if (!empty($report->qr_token)) {
            $existingShare = ReportShare::where('token_hash', ReportShare::hashToken($report->qr_token))->first();
            if ($existingShare && $existingShare->isAccessible()) {
                return route('shared-reports.short', ['token' => $report->qr_token]);
            }
        }

        $rawToken = bin2hex(random_bytes(16));
        $validityHours = max(1, (int) Setting::get('report_qr_validity_hours', Setting::get('report_share_expiry_hours', 168)));

        $patient = $order->patient;
        $contact = $patient?->mobile ?: ($patient?->email ?: ($order->order_number));
        $masked = $patient?->mobile
            ? ReportShare::maskContact($patient->mobile, ReportShare::CHANNEL_WHATSAPP)
            : ($patient?->email ? ReportShare::maskContact($patient->email, ReportShare::CHANNEL_EMAIL) : 'QR Access');

        ReportShare::create([
            'lab_order_id' => $order->id,
            'report_id' => $report->id,
            'report_version' => $report->version,
            'shared_by' => $report->released_by ?? $report->verified_by,
            'channel' => ReportShare::CHANNEL_QR,
            'recipient_contact' => $contact,
            'recipient_masked' => $masked,
            'scope' => 'all',
            'selected_order_test_ids' => null,
            'attach_pdf' => false,
            'token_hash' => ReportShare::hashToken($rawToken),
            'status' => ReportShare::STATUS_LINK_GENERATED,
            'consent_confirmed_at' => now(),
            'recipient_confirmed_at' => now(),
            'expires_at' => now()->addHours($validityHours),
        ]);

        $report->updateQuietly(['qr_token' => $rawToken]);

        return route('shared-reports.short', ['token' => $rawToken]);
    }

    /**
     * Generate or retrieve a persistent, order-specific QR access URL for invoices/receipts.
     * Allows status checking before release and verified report access after release.
     */
    public function getOrCreateOrderQrUrl(object $order): ?string
    {
        if (!$order instanceof LabOrder || empty($order->id) || $order->status === 'cancelled') {
            return null;
        }

        if (Setting::get('report_show_qr_code', '1') !== '1' || Setting::get('report_online_access_enabled', '1') !== '1') {
            return null;
        }

        if (!empty($order->qr_token) && !empty($order->qr_token_hash)) {
            return route('shared-reports.order-short', ['token' => $order->qr_token]);
        }

        $rawToken = bin2hex(random_bytes(16));
        $order->updateQuietly([
            'qr_token' => $rawToken,
            'qr_token_hash' => ReportShare::hashToken($rawToken),
        ]);

        return route('shared-reports.order-short', ['token' => $rawToken]);
    }
}
