<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Collection;

class InvoicePaginationService
{
    public function __construct(protected ReportShareService $shareService)
    {
    }

    /**
     * Prepare normalized invoice data and determine whether it fits in a Half-A4 slot
     * or requires content-aware multi-page A4 pagination.
     */
    public function buildRenderPlan(Invoice $inv, string $headerMode, ?string $requestedLayout = null): array
    {
        $sampleTypesMap = [];
        if ($inv->labOrder && $inv->labOrder->orderTests) {
            foreach ($inv->labOrder->orderTests as $ot) {
                if ($ot->result_status === 'cancelled') {
                    continue;
                }
                $rawSample = trim((string) ($ot->test->sample_type ?? ''));
                if ($rawSample !== '') {
                    foreach (explode(',', $rawSample) as $part) {
                        $clean = trim($part);
                        if ($clean !== '') {
                            $key = mb_strtolower($clean);
                            $sampleTypesMap[$key] = $sampleTypesMap[$key] ?? $clean;
                        }
                    }
                }
            }
        }
        $sampleTypes = array_values($sampleTypesMap);
        if (empty($sampleTypes)) {
            $sampleTypes[] = 'Blood';
        }
        $sampleTypeString = implode(', ', $sampleTypes);

        $cancelledTestIds = [];
        if ($inv->labOrder && $inv->labOrder->orderTests) {
            $cancelledTestIds = $inv->labOrder->orderTests
                ->where('result_status', 'cancelled')
                ->pluck('test_id')
                ->filter()
                ->all();
        }

        $testItems = collect();
        if ($inv->items && $inv->items->isNotEmpty()) {
            $activeItems = empty($cancelledTestIds)
                ? $inv->items
                : $inv->items->reject(fn($item) => $item->test_id && in_array($item->test_id, $cancelledTestIds, true))->values();
            foreach ($activeItems as $idx => $item) {
                $testItems->push([
                    'number' => $idx + 1,
                    'name' => (string) $item->description,
                    'amount' => (float) $item->amount,
                ]);
            }
        } elseif ($inv->labOrder && $inv->labOrder->orderTests->isNotEmpty()) {
            $activeOrderTests = $inv->labOrder->orderTests->where('result_status', '!=', 'cancelled')->values();
            foreach ($activeOrderTests as $idx => $ot) {
                $testItems->push([
                    'number' => $idx + 1,
                    'name' => (string) ($ot->test->test_name ?? 'Test'),
                    'amount' => (float) ($ot->price ?? 0),
                ]);
            }
        } else {
            $testItems->push([
                'number' => 1,
                'name' => 'General Laboratory Testing Services',
                'amount' => (float) $inv->total,
            ]);
        }

        $totalTests = $testItems->count();
        $estimatedLineCount = 0;
        foreach ($testItems as $ti) {
            $estimatedLineCount += max(1, (int) ceil(mb_strlen($ti['name']) / 38));
        }

        if ($requestedLayout === 'two_column' || $requestedLayout === 'two-column' || $requestedLayout === '2') {
            $useTwoColumn = true;
        } elseif ($requestedLayout === 'single' || $requestedLayout === 'single_column' || $requestedLayout === '1') {
            $useTwoColumn = false;
        } else {
            $useTwoColumn = ($totalTests > 6) || ($estimatedLineCount > 7 && $totalTests >= 4);
        }

        $qrUrl = $inv->labOrder ? $this->shareService->getOrCreateOrderQrUrl($inv->labOrder) : null;
        $payments = ($inv->relationLoaded('completedPayments') ? $inv->completedPayments : ($inv->payments ?? collect())->where('status', 'completed'))->values();

        // Estimate heights in points (1mm = 2.83465pt)
        $headerPt = match ($headerMode) {
            'letterhead' => 62.0,
            'none', 'without_header', 'no_header' => 0.0,
            default => 34.0,
        };

        $paymentsCount = $payments->count();
        $paymentsBlockPt = $paymentsCount > 0 ? (18.0 + ($paymentsCount * 11.5)) : 24.0;
        $qrBlockPt = $qrUrl ? 62.0 : 0.0;
        $totalsBlockPt = 68.0;
        $bottomSectionPt = max($totalsBlockPt, $paymentsBlockPt + $qrBlockPt);

        // Estimate investigation table height
        $itemsWithHeights = $testItems->map(function (array $item) use ($useTwoColumn) {
            $charsPerLine = $useTwoColumn ? 32 : 66;
            $lines = max(1, (int) ceil(mb_strlen($item['name']) / $charsPerLine));
            $item['lines'] = $lines;
            $item['height_pt'] = ($lines * 9.5) + 3.5;
            return $item;
        });

        if ($useTwoColumn) {
            $splitIndex = (int) ceil($totalTests / 2);
            $left = $itemsWithHeights->slice(0, $splitIndex)->values();
            $right = $itemsWithHeights->slice($splitIndex)->values();
            $leftH = $left->sum('height_pt');
            $rightH = $right->sum('height_pt');
            $tablePt = 16.0 + max($leftH, $rightH);
        } else {
            $tablePt = 16.0 + $itemsWithHeights->sum('height_pt');
        }

        // Half-A4 printable budget (~135mm = 382pt minus padding)
        $halfPrintablePt = 376.0;
        $halfUsedWithoutItems = $headerPt + 64.0 + 16.0 + $bottomSectionPt + 10.0;
        $fitsHalfA4 = ($halfUsedWithoutItems + $tablePt) <= $halfPrintablePt;

        $multiPageData = null;
        if (!$fitsHalfA4) {
            $multiPageData = $this->paginateForFullA4(
                $itemsWithHeights,
                $payments,
                $useTwoColumn,
                $headerPt,
                $qrUrl !== null,
                $totalsBlockPt
            );
        }

        return [
            'invoice' => $inv,
            'sampleTypeString' => $sampleTypeString,
            'testItems' => $itemsWithHeights,
            'useTwoColumn' => $useTwoColumn,
            'qrUrl' => $qrUrl,
            'fitsHalfA4' => $fitsHalfA4,
            'multiPage' => $multiPageData,
        ];
    }

    /**
     * Paginate investigations and optionally long payment histories across A4 portrait pages.
     */
    protected function paginateForFullA4(
        Collection $items,
        Collection $payments,
        bool $useTwoColumn,
        float $headerPt,
        bool $hasQr,
        float $totalsBlockPt
    ): array {
        // Full A4 printable height: 297mm = 841.89pt; minus 14mm vertical margins & footer = ~780pt
        $firstPageItemBudgetPt = max(200.0, 780.0 - $headerPt - 68.0 - 20.0);
        $contPageItemBudgetPt = max(240.0, 780.0 - $headerPt - 34.0 - 20.0);

        $itemPages = [];
        $remaining = $items->values();
        $pageIndex = 0;

        while ($remaining->isNotEmpty()) {
            $budget = ($pageIndex === 0) ? $firstPageItemBudgetPt : $contPageItemBudgetPt;
            $tableBudget = max(80.0, $budget - 20.0); // subtract table header

            // In two-column mode, each side gets $tableBudget height (so total capacity ~ 2x)
            $colBudget = $useTwoColumn ? ($tableBudget * 2.0) : $tableBudget;

            $taken = collect();
            $accHeight = 0.0;

            foreach ($remaining as $item) {
                if ($taken->isNotEmpty() && ($accHeight + $item['height_pt']) > $colBudget) {
                    break;
                }
                $taken->push($item);
                $accHeight += $item['height_pt'];
            }

            if ($useTwoColumn) {
                $half = (int) ceil($taken->count() / 2);
                $leftSlice = $taken->slice(0, $half)->values();
                $rightSlice = $taken->slice($half)->values();
                $usedH = 18.0 + max($leftSlice->sum('height_pt'), $rightSlice->sum('height_pt'));
            } else {
                $leftSlice = $taken;
                $rightSlice = collect();
                $usedH = 18.0 + $taken->sum('height_pt');
            }

            $itemPages[] = [
                'is_first' => ($pageIndex === 0),
                'left' => $leftSlice,
                'right' => $rightSlice,
                'used_height_pt' => $usedH,
                'page_budget_pt' => $budget,
            ];

            $remaining = $remaining->slice($taken->count())->values();
            $pageIndex++;
        }

        // Paginate payment transactions if there are many, and decide if financial summary + QR fit on last item page
        $qrHeightPt = $hasQr ? 64.0 : 0.0;
        $paymentRows = $payments->values();
        $paymentPages = [];

        if ($paymentRows->isEmpty()) {
            $paymentPages[] = ['payments' => collect(), 'is_final_summary_page' => true];
        } else {
            // Up to ~38 payment rows fit on a full A4 page with totals + QR
            $maxPaymentsPerPage = 38;
            $chunks = $paymentRows->chunk($maxPaymentsPerPage);
            $lastChunkIdx = $chunks->count() - 1;
            foreach ($chunks as $cIdx => $chunk) {
                $paymentPages[] = [
                    'payments' => $chunk->values(),
                    'is_final_summary_page' => ($cIdx === $lastChunkIdx),
                ];
            }
        }

        $firstPaymentBlockPt = max($totalsBlockPt, (18.0 + ($paymentPages[0]['payments']->count() * 11.5)) + $qrHeightPt);
        $lastItemPage = &$itemPages[count($itemPages) - 1];
        $remainingOnLastItemPage = $lastItemPage['page_budget_pt'] - $lastItemPage['used_height_pt'];

        $attachFirstPaymentToLastItemPage = (count($paymentPages) === 1) && ($remainingOnLastItemPage >= ($firstPaymentBlockPt + 14.0));

        return [
            'item_pages' => $itemPages,
            'payment_pages' => $paymentPages,
            'attach_bottom_to_last_item_page' => $attachFirstPaymentToLastItemPage,
        ];
    }
}
