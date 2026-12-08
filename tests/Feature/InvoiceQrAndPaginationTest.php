<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Report;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InvoiceQrAndPaginationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $billingUser;
    protected Patient $patient;
    protected LabOrder $order;
    protected Test $test;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $permBilling = Permission::firstOrCreate(['slug' => 'billing.view'], ['name' => 'View Billing', 'module' => 'Billing']);
        $adminRole->permissions()->syncWithoutDetaching([$permBilling->id]);

        $this->billingUser = User::factory()->create(['status' => 'active']);
        $this->billingUser->roles()->sync([$adminRole->id]);

        $dept = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);
        $this->test = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'INV_' . uniqid(),
            'test_name' => 'Fasting Glucose',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'price' => 150,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-INV-' . uniqid(),
            'name' => 'Karim Ali',
            'gender' => 'male',
            'age' => 38,
            'mobile' => '+919876543211',
            'registered_by' => $this->billingUser->id,
        ]);

        $this->order = LabOrder::create([
            'order_number' => 'ORD-INV-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'processing',
            'total_amount' => 150,
            'net_amount' => 150,
            'created_by' => $this->billingUser->id,
        ]);

        OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->test->id,
            'price' => 150,
            'status' => 'pending',
            'result_status' => 'submitted',
        ]);
    }

    protected function createInvoiceWithItems(int $count, int $paymentCount = 1, bool $longNames = false): Invoice
    {
        $inv = Invoice::create([
            'invoice_number' => 'INV-MP-' . $count . '-' . uniqid(),
            'lab_order_id' => $this->order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => $count * 100,
            'discount_amount' => 0,
            'total' => $count * 100,
            'amount_paid' => $count * 100,
            'amount_due' => 0,
            'payment_status' => 'paid',
            'created_by' => $this->billingUser->id,
        ]);

        for ($i = 1; $i <= $count; $i++) {
            $label = $longNames
                ? "Comprehensive Clinical Investigation Panel Number {$i} With Extended Methodology Description"
                : "Investigation Item {$i}";
            InvoiceItem::create([
                'invoice_id' => $inv->id,
                'description' => $label,
                'amount' => 100,
            ]);
        }

        for ($p = 1; $p <= $paymentCount; $p++) {
            Payment::create([
                'invoice_id' => $inv->id,
                'amount' => ($count * 100) / max(1, $paymentCount),
                'payment_method' => 'cash',
                'reference_number' => 'TXN-' . $p,
                'payment_date' => now(),
                'received_by' => $this->billingUser->id,
            ]);
        }

        return $inv->fresh(['patient', 'labOrder.orderTests.test', 'items', 'payments']);
    }

    public function test_minimal_qr_code_renders_on_invoice_when_enabled_and_hides_when_disabled(): void
    {
        $inv = $this->createInvoiceWithItems(5);

        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');

        $htmlEnabled = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('Scan for Report', $htmlEnabled);
        $this->assertStringContainsString('Check status &amp; download', $htmlEnabled);

        Setting::set('report_show_qr_code', '0', 'reports', 'text');
        $htmlDisabled = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringNotContainsString('Scan for Report', $htmlDisabled);
        $this->assertStringNotContainsString('Check status &amp; download', $htmlDisabled);
    }

    public function test_persistent_order_qr_shows_status_before_release_and_redirects_to_report_after_release(): void
    {
        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');

        $inv = $this->createInvoiceWithItems(1);
        view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();

        $token = $this->order->fresh()->qr_token;
        $this->assertNotEmpty($token);

        // Before release: shows status page without clinical findings
        $this->get(route('shared-reports.order-short', ['token' => $token]))
            ->assertStatus(200)
            ->assertSee($this->order->order_number)
            ->assertSee('Awaiting Verification');

        // After release: redirects to verified report access
        $report = Report::create([
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'released',
            'verified_by' => $this->billingUser->id,
            'verified_at' => now(),
            'released_by' => $this->billingUser->id,
            'released_at' => now(),
        ]);
        $this->order->update(['status' => 'released']);

        $res = $this->get(route('shared-reports.order-short', ['token' => $token]));
        $res->assertRedirect();
        $this->assertStringContainsString('/r/', $res->headers->get('Location'));
    }

    public function test_invoices_with_1_5_10_20_30_50_and_100_investigations_render_every_item_once_and_paginate_cleanly(): void
    {
        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');

        foreach ([1, 5, 10, 20, 30, 50, 100] as $count) {
            $inv = $this->createInvoiceWithItems($count, $count >= 50 ? 3 : 1, $count === 30);

            $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();

            for ($i = 1; $i <= $count; $i++) {
                $needle = $count === 30
                    ? ">Comprehensive Clinical Investigation Panel Number {$i} With Extended Methodology Description<"
                    : ">Investigation Item {$i}<";
                $this->assertEquals(1, substr_count($html, $needle), "Item {$i} of {$count} must appear exactly once.");
            }

            // Financial summary & QR code must appear exactly once (on final page)
            $this->assertEquals(1, substr_count($html, 'Grand Total:'));
            $this->assertEquals(1, substr_count($html, '>Scan for Report<'));

            $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])
                ->setPaper('a4', 'portrait')
                ->setOption('isPhpEnabled', true);
            $output = $pdf->output();
            $this->assertStringStartsWith('%PDF', $output);

            $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();
            if ($count <= 20) {
                $this->assertEquals(1, $pageCount, "{$count} items should fit on 1 A4 page.");
            } else {
                $this->assertGreaterThanOrEqual(1, $pageCount, "{$count} items should render cleanly.");
            }
            if ($count === 100) {
                $this->assertGreaterThanOrEqual(2, $pageCount, '100 items must span multiple A4 pages.');
                $this->assertStringContainsString("Page 1 of {$pageCount}", $html);
                $this->assertStringContainsString("Page {$pageCount} of {$pageCount}", $html);
            }
        }
    }
}
