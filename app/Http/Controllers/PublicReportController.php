<?php

namespace App\Http\Controllers;

use App\Mail\ReportShareOtpMail;
use App\Models\ReportShare;
use App\Services\ReportShareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PublicReportController extends Controller
{
    public function __construct(protected ReportShareService $shareService)
    {
    }

    protected function resolveShare(string $token): ?ReportShare
    {
        return ReportShare::with(['labOrder.patient', 'report'])
            ->where('token_hash', ReportShare::hashToken($token))
            ->first();
    }

    protected function isSessionVerified(ReportShare $share): bool
    {
        return session('verified_report_share_' . $share->id) === true;
    }

    protected function maskName(?string $name): string
    {
        if (!$name) {
            return 'Patient';
        }
        $parts = preg_split('/\s+/', trim($name));
        $masked = array_map(function ($part) {
            $len = mb_strlen($part);
            if ($len <= 1) {
                return $part . '*';
            }
            return mb_substr($part, 0, 1) . str_repeat('*', max(2, $len - 1));
        }, $parts);

        return implode(' ', $masked);
    }

    public function show(Request $request, string $token)
    {
        $branding = $this->shareService->getLabBranding();

        if (\App\Models\Setting::get('report_online_access_enabled', '1') !== '1') {
            return response()->view('reports.public_unavailable', [
                'share' => null,
                'branding' => $branding,
                'disabledReason' => 'Online report access is currently disabled by the laboratory.',
            ], 410);
        }

        $share = $this->resolveShare($token);

        if (!$share || !$share->isAccessible()) {
            return response()->view('reports.public_unavailable', [
                'share' => $share,
                'branding' => $branding,
            ], 410);
        }

        if ($this->isSessionVerified($share)) {
            return view('reports.public_access', [
                'share' => $share,
                'token' => $token,
                'branding' => $branding,
                'canDownloadPdf' => \App\Models\Setting::get('report_online_pdf_download_enabled', '1') === '1',
            ]);
        }

        $patient = $share->labOrder->patient;
        $hasEmailForOtp = ($share->channel === ReportShare::CHANNEL_EMAIL)
            || (!empty($patient?->email) && filter_var($patient->email, FILTER_VALIDATE_EMAIL));

        return view('reports.public_verify', [
            'share' => $share,
            'token' => $token,
            'branding' => $branding,
            'maskedName' => $this->maskName($patient?->name),
            'hasEmailForOtp' => $hasEmailForOtp,
            'otpSent' => session()->has('otp_sent_share_' . $share->id),
        ]);
    }

    public function sendOtp(Request $request, string $token)
    {
        $share = $this->resolveShare($token);
        if (!$share || !$share->isAccessible()) {
            return redirect()->route('shared-reports.show', ['token' => $token]);
        }

        $patient = $share->labOrder->patient;
        $targetEmail = $share->channel === ReportShare::CHANNEL_EMAIL
            ? $share->recipient_contact
            : ($patient?->email ?: null);

        if (!$targetEmail || !filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'No verified email address is on file for OTP delivery. Please verify using your registered mobile number and Patient ID.');
        }

        $otp = (string) random_int(100000, 999999);
        $share->update([
            'otp_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
        ]);

        $branding = $this->shareService->getLabBranding();
        Mail::to($targetEmail)->send(new ReportShareOtpMail($share, $otp, $branding));

        session(['otp_sent_share_' . $share->id => true]);

        return back()->with('success', 'A 6-digit verification code has been sent to ' . ReportShare::maskContact($targetEmail, ReportShare::CHANNEL_EMAIL) . '.');
    }

    public function verifyOtp(Request $request, string $token)
    {
        $share = $this->resolveShare($token);
        if (!$share || !$share->isAccessible()) {
            return redirect()->route('shared-reports.show', ['token' => $token]);
        }

        $mode = $request->input('verification_mode', 'otp');

        if ($mode === 'identity') {
            $request->validate([
                'patient_id_input' => 'required|string|max:50',
                'mobile_last4' => 'required|digits:4',
            ]);

            $patient = $share->labOrder->patient;
            $registeredDigits = preg_replace('/\D+/', '', (string) ($patient?->mobile ?? ''));
            $last4 = substr($registeredDigits, -4);

            if (
                !$patient
                || strcasecmp(trim($request->input('patient_id_input')), trim((string) $patient->patient_id)) !== 0
                || $last4 === ''
                || $request->input('mobile_last4') !== $last4
            ) {
                return back()->with('error', 'Identity details do not match our laboratory records.');
            }

            $share->update(['otp_verified_at' => now()]);
            session(['verified_report_share_' . $share->id => true]);

            return redirect()->route('shared-reports.show', ['token' => $token]);
        }

        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        if ($share->otp_attempts >= 5) {
            return back()->with('error', 'Too many failed verification attempts. Please request a new verification code.');
        }

        if (!$share->otp_hash || !$share->otp_expires_at || $share->otp_expires_at->isPast()) {
            return back()->with('error', 'Verification code has expired or was not requested. Please request a new code.');
        }

        if (!Hash::check($request->input('otp'), $share->otp_hash)) {
            $share->increment('otp_attempts');
            return back()->with('error', 'Invalid verification code. Please check and try again.');
        }

        $share->update([
            'otp_verified_at' => now(),
            'otp_hash' => null,
        ]);

        session(['verified_report_share_' . $share->id => true]);

        return redirect()->route('shared-reports.show', ['token' => $token]);
    }

    public function pdf(Request $request, string $token)
    {
        if (\App\Models\Setting::get('report_online_access_enabled', '1') !== '1') {
            abort(410, 'Online report access is currently disabled.');
        }

        $share = $this->resolveShare($token);
        if (!$share || !$share->isAccessible()) {
            abort(410, 'This shared report link is no longer available.');
        }

        if ($request->query('download') === '1' && \App\Models\Setting::get('report_online_pdf_download_enabled', '1') !== '1') {
            abort(403, 'Online PDF downloading is currently disabled by the laboratory.');
        }

        if (!$this->isSessionVerified($share)) {
            return redirect()->route('shared-reports.show', ['token' => $token])
                ->with('error', 'Please complete identity verification before accessing the report.');
        }

        $share->increment('access_count');
        $share->update(['last_accessed_at' => now()]);

        $pdfBinary = $this->shareService->generateConsolidatedPdfBinary($share);
        $filename = 'Report_' . str_replace('/', '_', $share->labOrder->order_number) . '_V' . $share->report_version . '.pdf';
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    /**
     * Persistent order-level QR endpoint for invoices:
     * shows test processing status before release, and redirects to verified report access after release.
     */
    public function orderStatus(Request $request, string $token)
    {
        $branding = $this->shareService->getLabBranding();

        if (\App\Models\Setting::get('report_online_access_enabled', '1') !== '1') {
            return response()->view('reports.public_unavailable', [
                'share' => null,
                'branding' => $branding,
                'disabledReason' => 'Online report access is currently disabled by the laboratory.',
            ], 410);
        }

        $order = \App\Models\LabOrder::with(['patient', 'currentReport', 'orderTests.test'])
            ->where('qr_token_hash', ReportShare::hashToken($token))
            ->first();

        if (!$order || $order->status === 'cancelled') {
            return response()->view('reports.public_unavailable', [
                'share' => null,
                'branding' => $branding,
                'disabledReason' => $order ? 'This test request has been cancelled.' : null,
            ], 410);
        }

        if ($order->status === 'released' && $order->currentReport && $order->currentReport->status === 'released') {
            $reportUrl = $this->shareService->getOrCreateQrAccessUrl($order, $order->currentReport);
            if ($reportUrl) {
                return redirect()->to($reportUrl);
            }
        }

        $testsStatus = $order->orderTests
            ->where('result_status', '!=', 'cancelled')
            ->map(function ($ot) {
                $statusLabel = match ($ot->result_status) {
                    'verified' => 'Verified',
                    'submitted' => 'Awaiting Verification',
                    'correction_required' => 'In Review',
                    default => 'In Progress',
                };
                return [
                    'name' => $ot->test->test_name ?? 'Laboratory Investigation',
                    'status' => $statusLabel,
                ];
            })
            ->values();

        return view('reports.public_order_status', [
            'order' => $order,
            'branding' => $branding,
            'maskedName' => $this->maskName($order->patient?->name),
            'testsStatus' => $testsStatus,
        ]);
    }
}
