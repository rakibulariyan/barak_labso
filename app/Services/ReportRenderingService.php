<?php

namespace App\Services;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Report;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ReportRenderingService
{
    /**
     * Retrieve eligible released tests belonging to the specified lab order.
     * When selectedTestIds is provided, validates that every requested ID
     * belongs to this order and is eligible (verified with results).
     *
     * @param LabOrder $order
     * @param array|null $selectedTestIds
     * @return Collection
     */
    public static function getEligibleOrderTests(LabOrder $order, ?array $selectedTestIds = null): Collection
    {
        // Eligible tests: verified result status, has at least one result row, and is a structured pathology test
        $eligibleOrderTests = OrderTest::where('lab_order_id', $order->id)
            ->where('result_status', 'verified')
            ->whereHas('results')
            ->whereHas('test', function ($q) {
                $q->where('test_type', '!=', 'manual_external');
            })
            ->with([
                'test.testDepartment',
                'test.reportSections',
                'test.matrixColumns',
                'test.referenceRanges',
                'results.parameter.reportSection',
                'results.parameter.referenceRanges',
                'results.parameter.parameterTest.referenceRanges',
                'results.matrixColumn',
            ])
            ->orderBy('id')
            ->get();

        foreach ($eligibleOrderTests as $ot) {
            foreach ($ot->results as $res) {
                $res->setRelation('orderTest', $ot);
            }
        }

        if ($selectedTestIds === null) {
            return $eligibleOrderTests;
        }

        // Clean and normalize requested IDs
        $cleanedIds = array_filter(array_map('strval', $selectedTestIds));

        if (empty($cleanedIds)) {
            abort(422, 'Please select at least one test to print.');
        }

        // Match by OrderTest primary key first
        $matched = $eligibleOrderTests->filter(function ($ot) use ($cleanedIds) {
            return in_array((string)$ot->id, $cleanedIds, true);
        });

        // If not all matched by OrderTest ID, check if passed as Test definition IDs
        if ($matched->count() < count(array_unique($cleanedIds))) {
            $matchedByTestId = $eligibleOrderTests->filter(function ($ot) use ($cleanedIds) {
                return in_array((string)$ot->test_id, $cleanedIds, true);
            });
            if ($matchedByTestId->count() === count(array_unique($cleanedIds))) {
                $matched = $matchedByTestId;
            }
        }

        // Validate that every requested ID matched an eligible test of THIS order
        if ($matched->count() !== count(array_unique($cleanedIds)) || $matched->isEmpty()) {
            abort(422, 'One or more selected tests do not belong to this test request or are not eligible for printing.');
        }

        return $matched->values();
    }

    /**
     * Shared report-rendering pipeline generating identical PDF documents for both
     * Print All and Custom Print workflows.
     *
     * @param LabOrder $order
     * @param Report $report
     * @param Collection|null $eligibleOrderTests
     * @param string|null $headerStyleOverride
     * @return \Barryvdh\DomPDF\PDF
     */
    public static function renderPdf(
        LabOrder $order,
        Report $report,
        ?Collection $eligibleOrderTests = null,
        ?string $headerStyleOverride = null
    ): \Barryvdh\DomPDF\PDF {
        $orderWithDetails = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
        ])->findOrFail($order->id);

        $orderTestsToRender = $eligibleOrderTests ?? self::getEligibleOrderTests($order);
        foreach ($orderTestsToRender as $ot) {
            $ot->setRelation('labOrder', $orderWithDetails);
            foreach ($ot->results as $res) {
                $res->setRelation('orderTest', $ot);
            }
        }
        $orderWithDetails->setRelation('orderTests', $orderTestsToRender);

        $pathologist = $report->verifier ?: Auth::user();
        $reportSettings = Setting::pluck('value', 'key')->all();

        return Pdf::loadView('pdf.report', [
            'order' => $orderWithDetails,
            'report' => $report,
            'version' => $report->version,
            'pathologist' => $pathologist,
            'comment' => $report->pathologist_comment,
            'headerStyle' => $headerStyleOverride,
            'reportSettings' => $reportSettings,
        ])->setPaper('a4', 'portrait')
          ->setOption('isPhpEnabled', true)
          ->setOption('isFontSubsettingEnabled', true);
    }
}
