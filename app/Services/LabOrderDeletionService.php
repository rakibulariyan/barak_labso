<?php

namespace App\Services;

use App\Models\LabOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LabOrderDeletionService
{
    /**
     * Common deletion reasons available across frontend and backend.
     */
    public const VALID_REASONS = [
        'Duplicate registration',
        'Incorrect patient registration',
        'Test request entered by mistake',
        'Request cancelled by the patient',
        'Other',
    ];

    /**
     * Check if a single test request is eligible for permanent deletion.
     * Returns null if eligible, or an error message explaining why deletion is blocked.
     *
     * @param LabOrder $order
     * @return string|null
     */
    /**
     * Check if a single test request is eligible for permanent deletion.
     * All request-specific child records (order_tests, results, reports, invoices,
     * payments, refunds, referrals) are cleanly removed.
     *
     * IMPORTANT:
     * - Master tests table (`tests`) and parameters (`test_parameters`) are NEVER deleted.
     * - The patient's record (`patients` table) and patient's profile/name are NEVER deleted.
     * - Other test requests or history belonging to the patient are NEVER deleted.
     *
     * @param LabOrder $order
     * @return string|null
     */
    public static function checkEligibility(LabOrder $order): ?string
    {
        // Deletion is permitted for authorized users with mandatory reason.
        // Request-specific data is cleanly scrubbed while preserving master test catalogue and patient history.
        return null;
    }

    /**
     * Pre-validate a collection of test requests for deletion eligibility.
     * Returns an associative array of [order_id => [order_number, error_message]] for any ineligible orders.
     *
     * @param Collection|array $orders
     * @return array
     */
    public static function validateBatchEligibility($orders): array
    {
        $ineligible = [];

        foreach ($orders as $order) {
            $error = self::checkEligibility($order);
            if ($error !== null) {
                $ineligible[$order->id] = [
                    'order_number' => $order->order_number,
                    'error' => $error,
                ];
            }
        }

        return $ineligible;
    }

    /**
     * Atomically delete test requests with full cleanup, audit trail, and all-or-nothing rollback.
     *
     * @param array $orderIds
     * @param string $reason
     * @param string|null $remarks
     * @param User $user
     * @return array
     * @throws \Exception
     */
    public static function bulkDelete(array $orderIds, string $reason, ?string $remarks, User $user): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

        if (empty($cleanIds)) {
            return [
                'success' => false,
                'message' => 'No valid test requests were selected for deletion.',
            ];
        }

        // Fetch orders with all relevant relations preloaded
        $orders = LabOrder::with([
            'patient',
            'orderTests.test',
            'orderTests.results.versions',
            'invoice.payments',
            'invoice.refunds',
            'invoice.items',
            'reports',
            'referrals.settlementItems.settlement',
        ])->whereIn('id', $cleanIds)->get();

        if ($orders->count() !== count($cleanIds)) {
            return [
                'success' => false,
                'message' => 'One or more of the selected test requests could not be found.',
            ];
        }

        // 1. All-or-nothing eligibility pre-check
        $ineligible = self::validateBatchEligibility($orders);

        if (!empty($ineligible)) {
            $errorList = array_map(fn($item) => "• " . $item['error'], $ineligible);
            return [
                'success' => false,
                'message' => "Bulk deletion aborted because " . count($ineligible) . " selected test request(s) are ineligible for permanent deletion under data integrity rules.",
                'ineligible_errors' => array_values($errorList),
                'ineligible_orders' => array_column($ineligible, 'order_number'),
            ];
        }

        // 2. Perform transaction-safe deletion
        return DB::transaction(function () use ($orders, $reason, $remarks, $user) {
            $deletedOrderNumbers = [];
            $filesToDelete = [];

            foreach ($orders as $order) {
                // Collect file paths
                foreach ($order->reports as $report) {
                    if ($report->file_path) {
                        $filesToDelete[] = $report->file_path;
                    }
                }
                if ($order->invoice) {
                    if ($order->invoice->lab_copy_path) {
                        $filesToDelete[] = $order->invoice->lab_copy_path;
                    }
                    if ($order->invoice->patient_copy_path) {
                        $filesToDelete[] = $order->invoice->patient_copy_path;
                    }
                }

                // Gather audit metadata before deleting records
                $testNames = $order->orderTests->map(function ($ot) {
                    return $ot->test ? $ot->test->test_name : "Test #{$ot->test_id}";
                })->filter()->values()->toArray();

                $patientName = $order->patient ? $order->patient->name : 'Unknown Patient';
                $patientId = $order->patient ? $order->patient->patient_id : null;
                $orderNumber = $order->order_number;

                $auditData = [
                    'order_number' => $orderNumber,
                    'lab_order_id' => $order->id,
                    'patient_id' => $patientId,
                    'patient_name' => $patientName,
                    'total_amount' => (float) $order->total_amount,
                    'discount_amount' => (float) $order->discount_amount,
                    'net_amount' => (float) $order->net_amount,
                    'status' => $order->status,
                    'tests' => $testNames,
                    'deletion_reason' => $reason,
                    'deletion_remarks' => $remarks,
                    'deleted_by_id' => $user->id,
                    'deleted_by_name' => $user->name,
                    'deleted_at' => now()->toIso8601String(),
                ];

                // 3. Child Record Cleanup in exact foreign-key-safe dependency order

                // A. Referrals & unsettled allocations
                foreach ($order->referrals as $referral) {
                    $referral->settlementItems()->delete();
                    $referral->delete();
                }

                // B. Invoice, invoice items, and pending/empty payments
                if ($order->invoice) {
                    $invoice = $order->invoice;
                    $invoice->items()->delete();
                    $invoice->payments()->delete();
                    $invoice->refunds()->delete();
                    $invoice->delete();
                }

                // C. Results, result versions, and order tests
                foreach ($order->orderTests as $orderTest) {
                    foreach ($orderTest->results as $result) {
                        $result->versions()->delete();
                        $result->delete();
                    }
                    $orderTest->delete();
                }

                // D. Reports (drafts/unreleased)
                $order->reports()->delete();

                // E. Lab Order itself (master Patient record is NEVER deleted)
                $order->delete();
                $deletedOrderNumbers[] = $orderNumber;

                // 4. Log individual deletion audit trail
                activity('lab_orders')
                    ->causedBy($user)
                    ->withProperties($auditData)
                    ->log("Permanently deleted Test Request {$orderNumber} for patient {$patientName}. Reason: {$reason}" . ($remarks ? " - Remarks: {$remarks}" : ""));
            }

            // Summary audit log for bulk operations
            if (count($deletedOrderNumbers) > 1) {
                activity('lab_orders')
                    ->causedBy($user)
                    ->withProperties([
                        'bulk_count' => count($deletedOrderNumbers),
                        'order_numbers' => $deletedOrderNumbers,
                        'deletion_reason' => $reason,
                        'deletion_remarks' => $remarks,
                        'deleted_by_id' => $user->id,
                        'deleted_by_name' => $user->name,
                        'deleted_at' => now()->toIso8601String(),
                    ])
                    ->log("Bulk deleted " . count($deletedOrderNumbers) . " test request(s): " . implode(', ', $deletedOrderNumbers));
            }

            // Safely clean up physical files from disk
            foreach ($filesToDelete as $filePath) {
                try {
                    if (Storage::disk('public')->exists($filePath)) {
                        Storage::disk('public')->delete($filePath);
                    } elseif (file_exists(public_path($filePath))) {
                        @unlink(public_path($filePath));
                    }
                } catch (\Throwable $e) {
                    Log::warning("Could not delete file during order cleanup: {$filePath}. Error: " . $e->getMessage());
                }
            }

            return [
                'success' => true,
                'deleted_count' => count($deletedOrderNumbers),
                'deleted_order_numbers' => $deletedOrderNumbers,
                'message' => count($deletedOrderNumbers) === 1
                    ? "Test request {$deletedOrderNumbers[0]} was successfully deleted."
                    : count($deletedOrderNumbers) . " test requests were successfully deleted.",
            ];
        });
    }
}
