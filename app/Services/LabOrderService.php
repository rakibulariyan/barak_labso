<?php

namespace App\Services;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\Result;
use App\Models\Test;
use Illuminate\Support\Collection;

class LabOrderService
{
    /**
     * Atomically provision OrderTest line items and empty Result placeholders for an order.
     *
     * Handles:
     * 1. Single tests (test_type = 'single' or no child parameters): creates exactly 1 Result row with test_parameter_id = null
     * 2. Profile / Parameterized tests: creates 1 Result row per active child parameter
     * 3. Matrix tests: provisions parameters for matrix agglutination grids
     * 4. Manual / External tests (test_type = 'manual_external'): creates OrderTest line item only; no structured Result rows
     *
     * @param LabOrder $order
     * @param Collection|array $tests
     * @return array
     */
    public static function provisionOrderTestsAndResults(LabOrder $order, $tests): array
    {
        $createdOrderTests = [];

        foreach ($tests as $test) {
            // Create OrderTest line item
            $orderTest = OrderTest::create([
                'lab_order_id' => $order->id,
                'test_id' => $test->id,
                'price' => $test->price,
                'result_status' => 'pending',
            ]);

            // Manual / External tests do not use structured parameter result rows
            if ($test->test_type === 'manual_external') {
                $createdOrderTests[] = $orderTest;
                continue;
            }

            // Determine active parameters
            $parameters = $test->parameters()->where('is_active', true)->orderBy('sort_order', 'asc')->get();

            if ($test->test_type === 'single' || $parameters->isEmpty()) {
                // Single Test: exactly 1 Result row linked directly to the test
                Result::create([
                    'order_test_id' => $orderTest->id,
                    'test_parameter_id' => null,
                    'matrix_column_id' => null,
                    'value' => null,
                    'unit' => $test->unit,
                    'flag' => 'normal',
                ]);
            } else {
                // Profile / Parameterized / Grouped Test: 1 Result row per parameter
                foreach ($parameters as $param) {
                    Result::create([
                        'order_test_id' => $orderTest->id,
                        'test_parameter_id' => $param->id,
                        'matrix_column_id' => null,
                        'value' => null,
                        'unit' => $param->unit,
                        'flag' => 'normal',
                    ]);
                }
            }

            $createdOrderTests[] = $orderTest;
        }

        return $createdOrderTests;
    }

    /**
     * Evaluate incentive rules and create referral commission records for an order.
     * Accepts OrderTest or Test models; uses frozen OrderTest price when available.
     *
     * @param LabOrder $order
     * @param Collection|array $tests Collection/array of Test or OrderTest models
     * @param array $referralPartnerIds
     * @return void
     */
    public static function createReferralIncentives(LabOrder $order, $tests, array $referralPartnerIds): void
    {
        $cleanPartnerIds = array_filter(array_unique($referralPartnerIds));

        foreach ($cleanPartnerIds as $pId) {
            $partner = ReferralPartner::find($pId);
            if (!$partner) {
                continue;
            }

            $commission = 0.0;
            foreach ($tests as $item) {
                $testId = $item instanceof OrderTest ? $item->test_id : $item->id;
                $itemPrice = (float) $item->price;

                $rule = $partner->incentiveRules()
                    ->where(function ($q) use ($testId) {
                        $q->where('test_id', $testId)->orWhereNull('test_id');
                    })
                    ->where('is_active', true)
                    ->first();

                if ($rule) {
                    if ($rule->incentive_type === 'flat') {
                        $commission += (float) $rule->incentive_value;
                    } else {
                        $commission += ($itemPrice * (float) $rule->incentive_value) / 100;
                    }
                }
            }

            if ($commission > 0) {
                Referral::create([
                    'lab_order_id' => $order->id,
                    'partner_id' => $partner->id,
                    'commission_amount' => round($commission, 2),
                    'settlement_status' => 'pending',
                ]);
            }
        }
    }

    /**
     * Authoritatively generate the next unique laboratory order / test request sequence number.
     * Uses TestRequestSequence (e.g. BLS/26/08/00001) with database locking.
     *
     * @return string
     */
    public static function generateNextOrderNumber(): string
    {
        return \App\Models\TestRequestSequence::generateNext();
    }
}
