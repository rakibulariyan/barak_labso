<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PatientDeletionService
{
    /**
     * Standard deletion reasons.
     */
    public const VALID_REASONS = [
        'Duplicate patient registration',
        'Registered by mistake',
        'Incorrect patient information',
        'Patient record created for testing purposes',
        'Other',
    ];

    /**
     * Check if a patient record is eligible for permanent deletion.
     * Returns an explanation string if deletion is blocked, or null if eligible.
     *
     * @param Patient $patient
     * @return string|null
     */
    public static function checkEligibility(Patient $patient): ?string
    {
        // 1. Released diagnostic reports
        $hasReleasedReports = $patient->labOrders()
            ->where(function ($q) {
                $q->where('status', 'released')
                  ->orWhereHas('reports', fn($rq) => $rq->where('status', 'released'));
            })->exists();

        if ($hasReleasedReports) {
            return "Patient {$patient->name} (ID: {$patient->patient_id}) has released medical diagnostic reports on file. Under diagnostic record retention regulations, patient clinical history cannot be deleted.";
        }

        // 2. Verified clinical results
        $hasVerifiedTests = $patient->labOrders()
            ->whereHas('orderTests', fn($q) => $q->where('result_status', 'verified'))
            ->exists();

        if ($hasVerifiedTests) {
            return "Patient {$patient->name} (ID: {$patient->patient_id}) has verified clinical test results. Diagnostic test records cannot be permanently removed.";
        }

        // 3. Finalized financial payments & refunds
        $hasFinancialTransactions = $patient->invoices()
            ->where(function ($q) {
                $q->where('amount_paid', '>', 0)
                  ->orWhereHas('payments', fn($pq) => $pq->whereIn('status', ['completed', 'successful']))
                  ->orWhereHas('refunds');
            })->exists();

        if ($hasFinancialTransactions) {
            return "Patient {$patient->name} (ID: {$patient->patient_id}) has recorded financial payments or refund records. Audited financial transactions must be preserved.";
        }

        // 4. Associated test requests / lab orders
        $orderCount = $patient->labOrders()->count();
        if ($orderCount > 0) {
            return "Patient {$patient->name} (ID: {$patient->patient_id}) has {$orderCount} associated test request(s). Please review or delete the individual test request(s) before deleting this patient.";
        }

        // 5. Associated invoices
        $invoiceCount = $patient->invoices()->count();
        if ($invoiceCount > 0) {
            return "Patient {$patient->name} (ID: {$patient->patient_id}) has {$invoiceCount} associated invoice record(s). Billing entries must be cleared before patient deletion.";
        }

        return null;
    }

    /**
     * Execute transactional deletion of selected patients with per-patient protection and audit logging.
     *
     * @param array $patientIds
     * @param string $reason
     * @param string|null $remarks
     * @param User $user
     * @return array
     */
    public static function bulkDelete(array $patientIds, string $reason, ?string $remarks, User $user): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $patientIds))));

        if (empty($cleanIds)) {
            return [
                'success' => false,
                'message' => 'No valid patients were selected for deletion.',
                'deleted_count' => 0,
                'blocked_count' => 0,
                'blocked_details' => [],
            ];
        }

        $patients = Patient::whereIn('id', $cleanIds)->get();

        if ($patients->isEmpty()) {
            return [
                'success' => false,
                'message' => 'The selected patient record(s) could not be found.',
                'deleted_count' => 0,
                'blocked_count' => 0,
                'blocked_details' => [],
            ];
        }

        $deletedCount = 0;
        $deletedNames = [];
        $blockedDetails = [];

        foreach ($patients as $patient) {
            $blockReason = self::checkEligibility($patient);

            if ($blockReason !== null) {
                $blockedDetails[] = [
                    'id' => $patient->id,
                    'patient_id' => $patient->patient_id,
                    'name' => $patient->name,
                    'error' => $blockReason,
                ];
                continue;
            }

            // Perform transactional deletion for this eligible patient
            DB::transaction(function () use ($patient, $reason, $remarks, $user, &$deletedCount, &$deletedNames) {
                $patientName = $patient->name;
                $patientId = $patient->patient_id;

                $auditData = [
                    'patient_id' => $patientId,
                    'patient_db_id' => $patient->id,
                    'name' => $patientName,
                    'gender' => $patient->gender,
                    'dob' => $patient->dob ? $patient->dob->format('Y-m-d') : null,
                    'age' => $patient->age,
                    'mobile' => $patient->mobile,
                    'city' => $patient->city,
                    'reason' => $reason,
                    'remarks' => $remarks,
                    'deleted_by_id' => $user->id,
                    'deleted_by_name' => $user->name,
                    'deleted_at' => now()->toIso8601String(),
                ];

                $patient->delete();

                activity('patients')
                    ->causedBy($user)
                    ->withProperties($auditData)
                    ->log("Permanently deleted Patient record {$patientName} (ID: {$patientId}). Reason: {$reason}" . ($remarks ? " - Remarks: {$remarks}" : ""));

                $deletedNames[] = "{$patientName} ({$patientId})";
                $deletedCount++;
            });
        }

        // Summary audit log for bulk operations
        if ($deletedCount > 1) {
            activity('patients')
                ->causedBy($user)
                ->withProperties([
                    'bulk_count' => $deletedCount,
                    'deleted_patients' => $deletedNames,
                    'reason' => $reason,
                    'remarks' => $remarks,
                    'deleted_by_id' => $user->id,
                    'deleted_by_name' => $user->name,
                    'deleted_at' => now()->toIso8601String(),
                ])
                ->log("Bulk deleted {$deletedCount} patient records: " . implode(', ', $deletedNames));
        }

        $blockedCount = count($blockedDetails);
        $isSuccess = $deletedCount > 0;

        $message = self::buildSummaryMessage($deletedCount, $blockedCount);

        return [
            'success' => $isSuccess,
            'message' => $message,
            'deleted_count' => $deletedCount,
            'deleted_patients' => $deletedNames,
            'blocked_count' => $blockedCount,
            'blocked_details' => $blockedDetails,
        ];
    }

    /**
     * Build user-friendly summary message.
     */
    private static function buildSummaryMessage(int $deletedCount, int $blockedCount): string
    {
        if ($deletedCount > 0 && $blockedCount === 0) {
            return $deletedCount === 1
                ? '1 patient record deleted successfully.'
                : "{$deletedCount} patient records deleted successfully.";
        }

        if ($deletedCount > 0 && $blockedCount > 0) {
            return "{$deletedCount} patient(s) deleted successfully. {$blockedCount} patient(s) could not be deleted due to existing clinical or financial records.";
        }

        return "None of the selected patients could be deleted because of data retention rules (existing test requests, reports, or invoices).";
    }
}
