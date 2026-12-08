<?php

namespace Tests\Feature;

use App\Jobs\SendReportShareEmailJob;
use App\Mail\ReportShareMail;
use App\Mail\ReportShareOtpMail;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReleasedReportsSharingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $staffUser;
    protected User $unauthorizedUser;
    protected Patient $patient;
    protected Test $test1;
    protected Test $test2;
    protected LabOrder $order;
    protected OrderTest $orderTest1;
    protected OrderTest $orderTest2;
    protected Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('lab_name', 'Barak Diagnostic Centre', 'general', 'text');
        Setting::set('lab_phone', '+91 9876500001', 'general', 'text');
        Setting::set('lab_email', 'reports@baraklab.test', 'general', 'text');

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $permView = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports', 'module' => 'Reports']);
        $permShare = Permission::firstOrCreate(['slug' => 'reports.share'], ['name' => 'Share Reports', 'module' => 'Reports']);
        $adminRole->permissions()->syncWithoutDetaching([$permView->id, $permShare->id]);

        $this->staffUser = User::factory()->create(['status' => 'active']);
        $this->staffUser->roles()->sync([$adminRole->id]);

        $guestRole = Role::firstOrCreate(['slug' => 'guest_test'], ['name' => 'Guest Test', 'is_active' => true]);
        $this->unauthorizedUser = User::factory()->create(['status' => 'active']);
        $this->unauthorizedUser->roles()->sync([$guestRole->id]);

        $dept = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);

        $this->test1 = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'GLU_' . uniqid(),
            'test_name' => 'Fasting Glucose',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 150,
            'is_active' => true,
        ]);

        $this->test2 = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'CHOL_' . uniqid(),
            'test_name' => 'Total Cholesterol',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 250,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-SHR-' . uniqid(),
            'name' => 'Amina Begum',
            'gender' => 'female',
            'age' => 34,
            'mobile' => '+919876543210',
            'email' => 'amina.patient@example.com',
            'registered_by' => $this->staffUser->id,
        ]);

        $this->order = LabOrder::create([
            'order_number' => 'ORD-SHR-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 400,
            'net_amount' => 400,
            'created_by' => $this->staffUser->id,
        ]);

        $this->orderTest1 = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->test1->id,
            'price' => 150,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $this->orderTest2 = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->test2->id,
            'price' => 250,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $this->orderTest1->id,
            'value' => '142.8',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '70-100',
        ]);

        Result::create([
            'order_test_id' => $this->orderTest2->id,
            'value' => '180',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '< 200',
        ]);

        $this->report = Report::create([
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'released',
            'verified_by' => $this->staffUser->id,
            'verified_at' => now(),
            'released_by' => $this->staffUser->id,
            'released_at' => now(),
        ]);
    }

    public function test_released_reports_directory_displays_stats_and_supports_ajax_filtering(): void
    {
        $response = $this->actingAs($this->staffUser)->get(route('reports.index'));
        $response->assertStatus(200);
        $response->assertSee('Released Reports');
        $response->assertSee('Released Today');
        $response->assertSee('Total Released Reports');
        $response->assertSee('Shared Today');
        $response->assertSee($this->patient->name);
        $response->assertSee($this->order->order_number);

        $ajaxResponse = $this->actingAs($this->staffUser)
            ->getJson(route('reports.index', ['search' => $this->patient->mobile]), ['X-Requested-With' => 'XMLHttpRequest']);
        $ajaxResponse->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertStringContainsString($this->order->order_number, $ajaxResponse->json('rows_html'));
    }

    public function test_unreleased_order_cannot_be_shared(): void
    {
        $this->order->update(['status' => 'processing']);

        $response = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'whatsapp',
                'recipient' => '+919876543210',
                'scope' => 'all',
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $response->assertStatus(422);
    }

    public function test_unauthorized_user_cannot_share_reports(): void
    {
        $this->actingAs($this->unauthorizedUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'whatsapp',
                'recipient' => '+919876543210',
                'scope' => 'all',
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ])
            ->assertStatus(403);
    }

    public function test_whatsapp_click_to_chat_share_creates_secure_link_and_tracks_opened_status(): void
    {
        $response = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'whatsapp',
                'recipient' => '+91 9876543210',
                'scope' => 'selected',
                'test_ids' => [$this->orderTest1->id],
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => ReportShare::STATUS_LINK_GENERATED,
            ]);

        $whatsappUrl = $response->json('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/919876543210?text=', $whatsappUrl);
        $this->assertStringNotContainsString('142.8', urldecode($whatsappUrl)); // Never leak clinical result values
        $this->assertStringNotContainsString('Fasting Glucose', urldecode($whatsappUrl));

        $shareId = $response->json('share_id');
        $share = ReportShare::findOrFail($shareId);
        $this->assertEquals('selected', $share->scope);
        $this->assertEquals([$this->orderTest1->id], $share->selected_order_test_ids);

        // Mark WhatsApp opened
        $this->actingAs($this->staffUser)
            ->postJson(route('reports.shares.opened', $shareId))
            ->assertStatus(200)
            ->assertJson(['status' => ReportShare::STATUS_WHATSAPP_OPENED]);
    }

    public function test_whatsapp_cloud_api_dispatch_when_configured(): void
    {
        Setting::set('whatsapp_cloud_token', 'test-wa-token', 'notifications', 'text');
        Setting::set('whatsapp_phone_number_id', '123456789', 'notifications', 'text');

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.TEST123']],
            ], 200),
        ]);

        $response = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'whatsapp_api',
                'recipient' => '+919876543210',
                'scope' => 'all',
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => ReportShare::STATUS_DELIVERED,
            ]);
    }

    public function test_email_share_sends_html_email_with_optional_consolidated_pdf_attachment(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'email',
                'recipient' => 'amina.patient@example.com',
                'scope' => 'all',
                'attach_pdf' => 1,
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => ReportShare::STATUS_EMAIL_SUBMITTED,
            ]);

        Mail::assertSent(ReportShareMail::class, function (ReportShareMail $mail) {
            return $mail->hasTo('amina.patient@example.com')
                && $mail->pdfBinary !== null
                && str_starts_with($mail->pdfBinary, '%PDF');
        });
    }

    public function test_public_shared_report_requires_otp_and_blocks_revoked_expired_or_amended_reports(): void
    {
        Mail::fake();

        $res = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'email',
                'recipient' => 'amina.patient@example.com',
                'scope' => 'all',
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $shareUrl = $res->json('share_url');
        $token = basename(parse_url($shareUrl, PHP_URL_PATH));
        $share = ReportShare::findOrFail($res->json('share_id'));

        // Unverified visitor cannot download PDF directly
        $this->get(route('shared-reports.pdf', ['token' => $token]))
            ->assertRedirect(route('shared-reports.show', ['token' => $token]));

        // Request OTP
        $capturedOtp = null;
        $this->post(route('shared-reports.otp', ['token' => $token]))->assertRedirect();
        Mail::assertSent(ReportShareOtpMail::class, function (ReportShareOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;
            return true;
        });
        $this->assertNotNull($capturedOtp);

        // Wrong OTP fails
        $this->post(route('shared-reports.verify', ['token' => $token]), ['otp' => '000000'])
            ->assertRedirect();
        $this->assertEquals(1, $share->fresh()->otp_attempts);

        // Correct OTP unlocks PDF
        $this->post(route('shared-reports.verify', ['token' => $token]), ['otp' => $capturedOtp])
            ->assertRedirect(route('shared-reports.show', ['token' => $token]));

        $pdfResponse = $this->get(route('shared-reports.pdf', ['token' => $token]));
        $pdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        // Amending/superseding the report automatically invalidates the share link
        $this->report->update(['status' => 'superseded']);
        $this->assertNotNull($share->fresh()->revoked_at);

        $this->get(route('shared-reports.show', ['token' => $token]))->assertStatus(410);
        $this->get(route('shared-reports.pdf', ['token' => $token]))->assertStatus(410);
    }

    public function test_share_history_resend_and_manual_revoke_actions(): void
    {
        Mail::fake();

        $res = $this->actingAs($this->staffUser)
            ->postJson(route('reports.share', $this->order->id), [
                'channel' => 'email',
                'recipient' => 'amina.patient@example.com',
                'scope' => 'all',
                'recipient_confirmed' => 1,
                'consent_confirmed' => 1,
            ]);

        $shareId = $res->json('share_id');

        $history = $this->actingAs($this->staffUser)
            ->getJson(route('reports.share-history', $this->order->id));
        $history->assertStatus(200)
            ->assertJsonPath('shares.0.id', $shareId)
            ->assertJsonPath('shares.0.status', ReportShare::STATUS_EMAIL_SUBMITTED);

        // Resend creates a new share entry
        $this->actingAs($this->staffUser)
            ->postJson(route('reports.shares.resend', $shareId))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Revoke original share
        $this->actingAs($this->staffUser)
            ->postJson(route('reports.shares.revoke', $shareId))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals(ReportShare::STATUS_REVOKED, ReportShare::find($shareId)->status);
    }

    public function test_email_job_failure_marks_share_as_failed(): void
    {
        $share = ReportShare::create([
            'lab_order_id' => $this->order->id,
            'report_id' => $this->report->id,
            'report_version' => 1,
            'shared_by' => $this->staffUser->id,
            'channel' => ReportShare::CHANNEL_EMAIL,
            'recipient_contact' => 'fail@example.com',
            'recipient_masked' => 'fa***@example.com',
            'scope' => 'all',
            'token_hash' => ReportShare::hashToken('test-token-' . uniqid()),
            'status' => ReportShare::STATUS_EMAIL_SUBMITTED,
            'expires_at' => now()->addDays(7),
        ]);

        $job = new SendReportShareEmailJob($share->id, 'http://localhost/shared-reports/test');
        $job->failed(new \RuntimeException('SMTP connection refused'));

        $fresh = $share->fresh();
        $this->assertEquals(ReportShare::STATUS_FAILED, $fresh->status);
        $this->assertEquals('SMTP connection refused', $fresh->error_message);
    }
}
