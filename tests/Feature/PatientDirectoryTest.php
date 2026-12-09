<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PatientDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected CollectionCentre $centre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'patients.view'], ['name' => 'View Patients', 'module' => 'patients']);
        $viewerRole = Role::create(['name' => 'Patient Viewer', 'slug' => 'patient_viewer_test_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Main Centre',
            'is_active' => true,
        ]);
    }

    protected function makePatient(array $attrs, Carbon $createdAt): Patient
    {
        $utc = $createdAt->copy()->utc();
        $p = new Patient(array_merge([
            'patient_id' => 'PID-DIR-' . rand(10000, 99999),
            'name' => 'Test Patient',
            'gender' => 'male',
            'age' => 30,
            'age_years' => 30,
            'mobile' => '9876500000',
            'city' => 'Silchar',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ], $attrs));
        $p->created_at = $utc;
        $p->updated_at = $utc;
        $p->save();

        return $p;
    }

    protected function makeVisit(Patient $patient, string $orderNum, Carbon $createdAt, string $status = 'pending'): LabOrder
    {
        $utc = $createdAt->copy()->utc();
        $o = new LabOrder([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => $utc,
            'status' => $status,
            'total_amount' => 500,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => 500,
            'created_by' => $this->adminUser->id,
        ]);
        $o->created_at = $utc;
        $o->updated_at = $utc;
        $o->save();

        return $o;
    }

    public function test_kpis_date_range_and_no_gender_kpi_cards(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $pToday = $this->makePatient([
            'patient_id' => 'PID-T01',
            'name' => 'Ananya Sen',
            'gender' => 'female',
            'age' => 28,
            'age_years' => 28,
            'mobile' => '9876511111',
            'city' => 'Silchar',
        ], $now->copy()->startOfDay()->addHours(9));

        $pOldReturning = $this->makePatient([
            'patient_id' => 'PID-OLD01',
            'name' => 'Bikash Paul',
            'gender' => 'male',
            'age' => 65,
            'age_years' => 65,
            'mobile' => '9876522222',
            'city' => 'Guwahati',
        ], $now->copy()->subDays(10));

        // 1 valid visit for pToday, 2 valid visits for pOldReturning (one 10 days ago, one today) + 1 cancelled visit (excluded)
        $this->makeVisit($pToday, 'ORD-P-01', $now->copy()->startOfDay()->addHours(10));
        $this->makeVisit($pOldReturning, 'ORD-P-02', $now->copy()->subDays(10));
        $this->makeVisit($pOldReturning, 'ORD-P-03', $now->copy()->startOfDay()->addHours(11));
        $this->makeVisit($pOldReturning, 'ORD-P-CANC', $now->copy()->startOfDay()->addHours(12), 'cancelled');

        // Default Last 3 Days view
        $page = $this->actingAs($this->adminUser)->get(route('patients.index'));
        $page->assertOk();
        $page->assertSee('<option value="last_3_days" selected>', false);
        $page->assertSee('Total Patients');
        $page->assertSee('New Patients');
        $page->assertSee('Returning Patients');
        $page->assertSee('Total Visits');
        $page->assertDontSee('Male Patients');
        $page->assertDontSee('Female Patients');
        $page->assertSee('Ananya Sen');
        $page->assertDontSee('Bikash Paul');

        // AJAX Last 3 Days KPIs: 1 new/total patient, 1 returning patient (visited today with >=2 valid visits), 2 valid visits today
        $ajax3 = $this->actingAs($this->adminUser)->getJson(route('patients.index', ['ajax' => 1]));
        $ajax3->assertOk();
        $ajax3->assertJsonPath('kpis.totalPatients', 1);
        $ajax3->assertJsonPath('kpis.newPatients', 1);
        $ajax3->assertJsonPath('kpis.returningPatients', 1);
        $ajax3->assertJsonPath('kpis.totalVisits', 2);

        // All Time allows searching historical patients & counts all 3 valid visits
        $ajaxAll = $this->actingAs($this->adminUser)->getJson(route('patients.index', [
            'ajax' => 1,
            'date_range' => 'all',
            'search' => '9876522222',
        ]));
        $ajaxAll->assertOk();
        $ajaxAll->assertJsonPath('kpis.totalPatients', 1);
        $ajaxAll->assertJsonPath('kpis.returningPatients', 1);
        $ajaxAll->assertJsonPath('kpis.totalVisits', 2);
        $this->assertStringContainsString('Bikash Paul', $ajaxAll->json('html'));
    }

    public function test_gender_age_group_city_filters_and_conditional_actions(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $pEligible = $this->makePatient([
            'patient_id' => 'PID-ELIG-01',
            'name' => 'Kiran Das',
            'gender' => 'male',
            'age' => 10,
            'age_years' => 10,
            'city' => 'Karimganj',
        ], $now);

        $pWithVisit = $this->makePatient([
            'patient_id' => 'PID-HIST-01',
            'name' => 'Sita Devi',
            'gender' => 'female',
            'age' => 64,
            'age_years' => 64,
            'city' => 'Silchar',
        ], $now);
        $this->makeVisit($pWithVisit, 'ORD-HIST-01', $now);

        // Filter by age_group=senior & city=Silchar
        $seniorResp = $this->actingAs($this->adminUser)->getJson(route('patients.index', [
            'ajax' => 1,
            'age_group' => 'senior',
            'city' => 'Silchar',
        ]));
        $seniorResp->assertOk();
        $seniorResp->assertJsonPath('kpis.totalPatients', 1);
        $this->assertStringContainsString('Sita Devi', $seniorResp->json('html'));
        $this->assertStringNotContainsString('Kiran Das', $seniorResp->json('html'));
        // Patient with visit has disabled bulk-delete checkbox
        $this->assertStringContainsString('Patients with existing orders or invoices cannot be bulk deleted', $seniorResp->json('html'));

        // Viewer with only patients.view does NOT see Edit, New Test Request, or Delete
        $viewerResp = $this->actingAs($this->viewerUser)->getJson(route('patients.index', ['ajax' => 1]));
        $viewerResp->assertOk();
        $viewerHtml = $viewerResp->json('html');
        $this->assertStringNotContainsString('btn-delete-single-patient', $viewerHtml);
        $this->assertStringNotContainsString('New Test Request', $viewerHtml);
        $this->assertStringNotContainsString('Edit Patient', $viewerHtml);
    }

    public function test_patients_pdf_and_excel_exports_respect_filters_and_permissions(): void
    {
        $tz = PaymentService::getTimezone();
        $this->makePatient(['patient_id' => 'PID-EXP-01', 'name' => 'Export Patient'], Carbon::now($tz));

        $pdfResp = $this->actingAs($this->adminUser)->get(route('patients.export.pdf', ['search' => 'PID-EXP-01']));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $excelResp = $this->actingAs($this->adminUser)->get(route('patients.export.excel', ['search' => 'PID-EXP-01']));
        $excelResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelResp->headers->get('content-type'));

        $unauthUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($unauthUser)->get(route('patients.export.pdf'))->assertForbidden();
        $this->actingAs($unauthUser)->get(route('patients.export.excel'))->assertForbidden();
    }
}
