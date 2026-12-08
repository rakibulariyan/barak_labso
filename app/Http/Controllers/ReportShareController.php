<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\ReportShare;
use App\Services\ReportRenderingService;
use App\Services\ReportShareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ReportShareController extends Controller
{
    public function __construct(protected ReportShareService $shareService)
    {
    }

    protected function authorizeShare(): void
    {
        $user = Auth::user();
        if (!$user || (!$user->hasPermission('reports.share') && !$user->hasPermission('reports.view') && !$user->hasRole('admin'))) {
            abort(403, 'Unauthorized to share laboratory reports.');
        }
    }

    public function prepare(Request $request, $orderId)
    {
        $this->authorizeShare();

        $order = LabOrder::with(['patient', 'currentReport'])->findOrFail($orderId);
        $report = $this->shareService->validateShareableOrder($order);

        $eligibleTests = ReportRenderingService::getEligibleOrderTests($order)
            ->map(function ($ot) {
                return [
                    'id' => $ot->id,
                    'test_id' => $ot->test_id,
                    'test_name' => $ot->test->test_name ?? 'Unnamed Test',
                    'test_code' => $ot->test->test_code ?: '—',
                    'department' => $ot->test->testDepartment->name ?? 'General Pathology',
                    'result_status' => $ot->result_status,
                ];
            })
            ->values();

        $placeholderUrl = '{secure_report_url}';
        $whatsappTemplate = $this->shareService->buildWhatsAppMessage($order, $report, $placeholderUrl);
        $emailTemplate = $this->shareService->buildEmailMessage($order, $report);

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'patient_name' => $order->patient ? $order->patient->name : 'Unknown Patient',
                'patient_id' => $order->patient ? $order->patient->patient_id : 'N/A',
                'mobile' => $order->patient ? ($order->patient->mobile ?? '') : '',
                'email' => $order->patient ? ($order->patient->email ?? '') : '',
                'age_gender' => ($order->patient ? $order->patient->getAgeDisplayOn($order->created_at) : 'N/A') . ' / ' . ucfirst($order->patient->gender ?? '-'),
            ],
            'report' => [
                'id' => $report->id,
                'version' => $report->version,
                'status' => $report->status,
                'released_at' => $report->released_at ? $report->released_at->format('d M Y, h:i A') : '—',
            ],
            'tests' => $eligibleTests,
            'whatsapp_cloud_configured' => $this->shareService->hasWhatsAppCloudApi(),
            'templates' => [
                'whatsapp' => $whatsappTemplate,
                'email_subject' => $emailTemplate['subject'],
                'email_body' => $emailTemplate['body'],
            ],
        ]);
    }

    public function store(Request $request, $orderId)
    {
        $this->authorizeShare();

        $order = LabOrder::with(['patient', 'currentReport'])->findOrFail($orderId);
        $report = $this->shareService->validateShareableOrder($order);

        $validator = Validator::make($request->all(), [
            'channel' => 'required|in:whatsapp,whatsapp_api,email',
            'recipient' => 'required|string|max:191',
            'scope' => 'required|in:all,selected',
            'test_ids' => 'required_if:scope,selected|array',
            'test_ids.*' => 'integer',
            'attach_pdf' => 'nullable|boolean',
            'custom_message' => 'nullable|string|max:3000',
            'recipient_confirmed' => 'accepted',
            'consent_confirmed' => 'accepted',
        ], [
            'recipient_confirmed.accepted' => 'Please confirm the recipient contact information before sharing.',
            'consent_confirmed.accepted' => 'Please confirm patient consent for electronic report sharing.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $channel = $request->input('channel');
        $recipient = trim($request->input('recipient'));

        if ($channel === ReportShare::CHANNEL_EMAIL) {
            if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please enter a valid email address.',
                ], 422);
            }
        } else {
            $digits = preg_replace('/\D+/', '', $recipient);
            if (strlen($digits) < 7 || strlen($digits) > 15) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please enter a valid mobile number (7 to 15 digits).',
                ], 422);
            }
        }

        if ($channel === ReportShare::CHANNEL_WHATSAPP_API && !$this->shareService->hasWhatsAppCloudApi()) {
            return response()->json([
                'success' => false,
                'message' => 'WhatsApp Business Cloud API credentials are not configured.',
            ], 422);
        }

        $scope = $request->input('scope', 'all');
        $selectedIds = $this->shareService->normalizeSelectedTestIds($order, $scope, $request->input('test_ids'));
        $attachPdf = $request->boolean('attach_pdf', false);
        $customMessage = $request->input('custom_message');

        $created = $this->shareService->createShareRecord(
            $order,
            $report,
            $channel,
            $recipient,
            $scope,
            $selectedIds,
            $attachPdf,
            $customMessage,
            (int) Auth::id()
        );

        /** @var ReportShare $share */
        $share = $created['share'];
        $shareUrl = $created['share_url'];

        if ($channel === ReportShare::CHANNEL_WHATSAPP) {
            $messageText = $customMessage
                ? str_replace('{secure_report_url}', $shareUrl, $customMessage)
                : $this->shareService->buildWhatsAppMessage($order, $report, $shareUrl);

            if (!str_contains($messageText, $shareUrl)) {
                $messageText .= "\n\n" . $shareUrl;
            }

            $whatsappUrl = $this->shareService->buildWhatsAppClickToChatUrl($recipient, $messageText);

            return response()->json([
                'success' => true,
                'share_id' => $share->id,
                'status' => $share->status,
                'share_url' => $shareUrl,
                'whatsapp_url' => $whatsappUrl,
                'message' => 'Secure report link generated. Opening WhatsApp for handoff (delivery is not confirmed by provider).',
            ]);
        }

        if ($channel === ReportShare::CHANNEL_WHATSAPP_API) {
            $messageText = $customMessage
                ? str_replace('{secure_report_url}', $shareUrl, $customMessage)
                : $this->shareService->buildWhatsAppMessage($order, $report, $shareUrl);

            $result = $this->shareService->dispatchWhatsAppCloudApi($share, $shareUrl, $messageText);

            return response()->json([
                'success' => $result['success'],
                'share_id' => $share->id,
                'status' => $share->fresh()->status,
                'share_url' => $shareUrl,
                'message' => $result['success']
                    ? 'Report notification sent via WhatsApp Business Cloud API.'
                    : ($result['error'] ?? 'Failed to send via WhatsApp Business Cloud API.'),
            ], $result['success'] ? 200 : 502);
        }

        // Email channel
        $this->shareService->dispatchEmailShare($share, $shareUrl);

        return response()->json([
            'success' => true,
            'share_id' => $share->id,
            'status' => $share->fresh()->status,
            'share_url' => $shareUrl,
            'message' => 'Report email has been queued for delivery.',
        ]);
    }

    public function markWhatsAppOpened(Request $request, ReportShare $share)
    {
        $this->authorizeShare();

        if ($share->channel === ReportShare::CHANNEL_WHATSAPP && $share->status === ReportShare::STATUS_LINK_GENERATED) {
            $share->update(['status' => ReportShare::STATUS_WHATSAPP_OPENED]);
        }

        return response()->json([
            'success' => true,
            'status' => $share->status,
        ]);
    }

    public function history(Request $request, $orderId)
    {
        $this->authorizeShare();

        $order = LabOrder::with('patient')->findOrFail($orderId);

        $shares = ReportShare::with(['employee', 'revoker', 'report'])
            ->where('lab_order_id', $order->id)
            ->latest()
            ->get()
            ->map(function (ReportShare $share) {
                $effectiveStatus = $share->effective_status;

                return [
                    'id' => $share->id,
                    'channel' => $share->channel,
                    'channel_label' => $share->channel_label,
                    'recipient_masked' => $share->recipient_masked,
                    'report_version' => $share->report_version,
                    'scope' => $share->scope,
                    'attach_pdf' => (bool) $share->attach_pdf,
                    'employee_name' => $share->employee->name ?? 'System',
                    'created_at' => $share->created_at ? $share->created_at->format('d M Y, h:i A') : '—',
                    'expires_at' => $share->expires_at ? $share->expires_at->format('d M Y, h:i A') : '—',
                    'status' => $effectiveStatus,
                    'error_message' => $share->error_message,
                    'revoke_reason' => $share->revoke_reason,
                    'access_count' => $share->access_count,
                    'can_resend' => !$share->isRevoked() && $share->isReportValid(),
                    'can_revoke' => !$share->isRevoked() && !$share->isExpired(),
                ];
            });

        return response()->json([
            'success' => true,
            'order_number' => $order->order_number,
            'patient_name' => $order->patient ? $order->patient->name : 'Unknown Patient',
            'shares' => $shares,
        ]);
    }

    public function resend(Request $request, ReportShare $share)
    {
        $this->authorizeShare();

        $order = $share->labOrder()->with(['patient', 'currentReport'])->firstOrFail();
        $report = $this->shareService->validateShareableOrder($order);

        if ($share->isRevoked()) {
            return response()->json([
                'success' => false,
                'message' => 'This share link has been revoked and cannot be resent.',
            ], 422);
        }

        $created = $this->shareService->createShareRecord(
            $order,
            $report,
            $share->channel,
            $share->recipient_contact,
            $share->scope,
            $share->selected_order_test_ids,
            (bool) $share->attach_pdf,
            $share->custom_message,
            (int) Auth::id()
        );

        /** @var ReportShare $newShare */
        $newShare = $created['share'];
        $shareUrl = $created['share_url'];

        if ($newShare->channel === ReportShare::CHANNEL_WHATSAPP) {
            $messageText = $this->shareService->buildWhatsAppMessage($order, $report, $shareUrl);
            $whatsappUrl = $this->shareService->buildWhatsAppClickToChatUrl($newShare->recipient_contact, $messageText);

            return response()->json([
                'success' => true,
                'share_id' => $newShare->id,
                'status' => $newShare->status,
                'whatsapp_url' => $whatsappUrl,
                'message' => 'New secure link generated for WhatsApp handoff.',
            ]);
        }

        if ($newShare->channel === ReportShare::CHANNEL_WHATSAPP_API) {
            $messageText = $this->shareService->buildWhatsAppMessage($order, $report, $shareUrl);
            $result = $this->shareService->dispatchWhatsAppCloudApi($newShare, $shareUrl, $messageText);

            return response()->json([
                'success' => $result['success'],
                'share_id' => $newShare->id,
                'status' => $newShare->fresh()->status,
                'message' => $result['success'] ? 'Report resent via WhatsApp Business API.' : ($result['error'] ?? 'Failed to resend.'),
            ], $result['success'] ? 200 : 502);
        }

        $this->shareService->dispatchEmailShare($newShare, $shareUrl);

        return response()->json([
            'success' => true,
            'share_id' => $newShare->id,
            'status' => $newShare->fresh()->status,
            'message' => 'Report email queued for resend.',
        ]);
    }

    public function revoke(Request $request, ReportShare $share)
    {
        $this->authorizeShare();

        $reason = trim((string) $request->input('reason', 'Revoked by laboratory staff'));
        $share->revoke(Auth::id(), $reason ?: 'Revoked by laboratory staff');

        return response()->json([
            'success' => true,
            'message' => 'Share link revoked successfully.',
        ]);
    }
}
