<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_seeded_data_contains_at_least_five_employees_across_two_sites(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(2, Site::count());
        $this->assertGreaterThanOrEqual(5, Employee::count());

        $response = $this->get(route('attendance.index'));
        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('Menara Sudirman (Jakarta)');
        $response->assertSee('Kawasan Industri Rungkut (Surabaya)');
    }

    public function test_employee_can_check_in_and_check_out_with_automatic_timestamps(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 15, 30, 'Asia/Jakarta'));

        $this->seed();
        $employee = Employee::where('employee_code', 'OS-001')->firstOrFail();

        $checkInResponse = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
            'notes' => 'Shift pagi lobi utama',
        ]);

        $checkInResponse->assertRedirect(route('attendance.index'));
        $checkInResponse->assertSessionHas('success');

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-07')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertSame('2026-12-07', $attendance->attendance_date);
        $this->assertSame('08:15:30', $attendance->check_in_at->format('H:i:s'));
        $this->assertNull($attendance->check_out_at);
        $this->assertSame($employee->site_id, $attendance->site_id);

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 17, 5, 45, 'Asia/Jakarta'));

        $checkOutResponse = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_out',
            'notes' => 'Serah terima shift',
        ]);

        $checkOutResponse->assertRedirect(route('attendance.index'));
        $checkOutResponse->assertSessionHas('success');

        $attendance->refresh();
        $this->assertSame('17:05:45', $attendance->check_out_at->format('H:i:s'));
        $this->assertStringContainsString('Serah terima shift', (string) $attendance->notes);
    }

    public function test_prevents_duplicate_check_in_on_same_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 0, 0, 'Asia/Jakarta'));

        $this->seed();
        $employee = Employee::where('employee_code', 'OS-002')->firstOrFail();

        $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 9, 30, 0, 'Asia/Jakarta'));

        $duplicateResponse = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ]);

        $duplicateResponse->assertRedirect(route('attendance.index'));
        $duplicateResponse->assertSessionHas('error');
        $this->assertStringContainsString('sudah melakukan absen masuk hari ini', session('error'));

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-07')
            ->firstOrFail();

        $this->assertSame('08:00:00', $attendance->check_in_at->format('H:i:s'));
    }

    public function test_prevents_check_out_before_check_in(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 17, 0, 0, 'Asia/Jakarta'));

        $this->seed();
        $employee = Employee::where('employee_code', 'OS-003')->firstOrFail();

        $response = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_out',
        ]);

        $response->assertRedirect(route('attendance.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('belum melakukan absen masuk hari ini', session('error'));

        $this->assertNull(
            Attendance::where('employee_id', $employee->id)
                ->whereDate('attendance_date', '2026-12-07')
                ->first()
        );
    }

    public function test_prevents_duplicate_check_out_on_same_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 5, 0, 'Asia/Jakarta'));

        $this->seed();
        $employee = Employee::where('employee_code', 'OS-005')->firstOrFail();
        $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 17, 10, 0, 'Asia/Jakarta'));
        $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_out',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 18, 0, 0, 'Asia/Jakarta'));
        $duplicateOut = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_out',
        ]);

        $duplicateOut->assertRedirect(route('attendance.index'));
        $duplicateOut->assertSessionHas('error');
        $this->assertStringContainsString('sudah melakukan absen pulang hari ini', session('error'));

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-07')
            ->firstOrFail();

        $this->assertSame('17:10:00', $attendance->check_out_at->format('H:i:s'));
    }

    public function test_employee_can_check_in_on_consecutive_days(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 0, 0, 'Asia/Jakarta'));

        $this->seed();
        $employee = Employee::where('employee_code', 'OS-006')->firstOrFail();
        $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ])->assertSessionHas('success');

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 7, 55, 0, 'Asia/Jakarta'));
        $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ])->assertSessionHas('success');

        $this->assertSame(
            2,
            Attendance::where('employee_id', $employee->id)
                ->whereIn('attendance_date', ['2026-12-07', '2026-12-08'])
                ->count()
        );
    }

    public function test_history_and_recap_can_filter_by_date_and_site_and_export_csv(): void
    {
        $jakarta = Site::create([
            'code' => 'SITE-A',
            'name' => 'Site Jakarta Test',
            'location' => 'Jakarta',
            'shift_start' => '08:00:00',
            'shift_end' => '17:00:00',
            'is_active' => true,
        ]);

        $surabaya = Site::create([
            'code' => 'SITE-B',
            'name' => 'Site Surabaya Test',
            'location' => 'Surabaya',
            'shift_start' => '08:00:00',
            'shift_end' => '17:00:00',
            'is_active' => true,
        ]);

        $empJkt = Employee::create([
            'employee_code' => 'TEST-01',
            'full_name' => 'Andi Jakarta',
            'position' => 'Security',
            'site_id' => $jakarta->id,
            'is_active' => true,
        ]);

        $empSby = Employee::create([
            'employee_code' => 'TEST-02',
            'full_name' => 'Bima Surabaya',
            'position' => 'Teknisi',
            'site_id' => $surabaya->id,
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $empJkt->id,
            'site_id' => $jakarta->id,
            'attendance_date' => '2026-12-05',
            'check_in_at' => Carbon::create(2026, 12, 5, 8, 0, 0, 'Asia/Jakarta'),
            'check_out_at' => Carbon::create(2026, 12, 5, 17, 0, 0, 'Asia/Jakarta'),
        ]);

        Attendance::create([
            'employee_id' => $empSby->id,
            'site_id' => $surabaya->id,
            'attendance_date' => '2026-12-06',
            'check_in_at' => Carbon::create(2026, 12, 6, 8, 10, 0, 'Asia/Jakarta'),
            'check_out_at' => null,
        ]);

        $siteResponse = $this->get(route('attendance.history', ['site_id' => $jakarta->id]));
        $siteResponse->assertStatus(200);
        $siteResponse->assertSee('Andi Jakarta');
        $siteResponse->assertDontSee('Bima Surabaya');

        $dateResponse = $this->get(route('attendance.history', [
            'date_from' => '2026-12-06',
            'date_to' => '2026-12-06',
        ]));
        $dateResponse->assertStatus(200);
        $dateResponse->assertSee('Bima Surabaya');
        $dateResponse->assertDontSee('Andi Jakarta');

        $exportResponse = $this->get(route('attendance.export', ['site_id' => $jakarta->id]));
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('content-type'));
        $csvContent = $exportResponse->streamedContent();
        $this->assertStringContainsString('Andi Jakarta', $csvContent);
        $this->assertStringNotContainsString('Bima Surabaya', $csvContent);
    }

    public function test_employee_and_site_management_endpoints_work_with_validation(): void
    {
        $this->seed();
        $site = Site::firstOrFail();

        $this->get(route('employees.index'))->assertStatus(200);

        $createResponse = $this->post(route('employees.store'), [
            'employee_code' => 'os-099',
            'full_name' => 'Rama Saputra',
            'position' => 'Driver',
            'site_id' => $site->id,
        ]);

        $createResponse->assertRedirect(route('employees.index'));
        $createResponse->assertSessionHas('success');

        $created = Employee::where('employee_code', 'OS-099')->firstOrFail();
        $this->assertSame('Rama Saputra', $created->full_name);

        $duplicate = $this->post(route('employees.store'), [
            'employee_code' => 'OS-099',
            'full_name' => 'Duplikat',
            'site_id' => $site->id,
        ]);
        $duplicate->assertSessionHasErrors('employee_code');

        $secondSite = Site::where('id', '!=', $site->id)->firstOrFail();
        $this->put(route('employees.update', $created), [
            'employee_code' => 'OS-099',
            'full_name' => 'Rama Saputra Updated',
            'position' => 'Driver Senior',
            'site_id' => $secondSite->id,
            'is_active' => 1,
        ])->assertSessionHas('success');

        $created->refresh();
        $this->assertSame('Rama Saputra Updated', $created->full_name);
        $this->assertSame($secondSite->id, $created->site_id);

        $this->post(route('sites.store'), [
            'code' => 'site-bdg',
            'name' => 'Gedung Asia Afrika (Bandung)',
            'location' => 'Jl. Asia Afrika No. 12, Bandung',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('sites', ['code' => 'SITE-BDG']);
    }

    public function test_rejects_inactive_employee_and_invalid_attendance_inputs(): void
    {
        $this->seed();
        $employee = Employee::where('employee_code', 'OS-004')->firstOrFail();
        $employee->update(['is_active' => false]);

        $inactiveResponse = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'check_in',
        ]);
        $inactiveResponse->assertSessionHas('error');
        $this->assertStringContainsString('nonaktif', session('error'));

        $missingEmployee = $this->post(route('attendance.store'), [
            'action' => 'check_in',
        ]);
        $missingEmployee->assertSessionHasErrors('employee_id');

        $invalidAction = $this->post(route('attendance.store'), [
            'employee_id' => $employee->id,
            'action' => 'invalid_action',
        ]);
        $invalidAction->assertSessionHasErrors('action');
    }

    public function test_history_handles_reversed_dates_status_and_search_filters(): void
    {
        $site = Site::create([
            'code' => 'SITE-X',
            'name' => 'Site Filter Test',
            'location' => 'Jakarta',
            'shift_start' => '08:00:00',
            'shift_end' => '17:00:00',
            'is_active' => true,
        ]);

        $completeEmp = Employee::create([
            'employee_code' => 'FLT-01',
            'full_name' => 'Zaki Lengkap',
            'position' => 'Security',
            'site_id' => $site->id,
            'is_active' => true,
        ]);

        $incompleteEmp = Employee::create([
            'employee_code' => 'FLT-02',
            'full_name' => 'Yanti Belum Pulang',
            'position' => 'Cleaning',
            'site_id' => $site->id,
            'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $completeEmp->id,
            'site_id' => $site->id,
            'attendance_date' => '2026-12-04',
            'check_in_at' => Carbon::create(2026, 12, 4, 8, 0, 0, 'Asia/Jakarta'),
            'check_out_at' => Carbon::create(2026, 12, 4, 17, 0, 0, 'Asia/Jakarta'),
        ]);

        Attendance::create([
            'employee_id' => $incompleteEmp->id,
            'site_id' => $site->id,
            'attendance_date' => '2026-12-05',
            'check_in_at' => Carbon::create(2026, 12, 5, 8, 15, 0, 'Asia/Jakarta'),
            'check_out_at' => null,
        ]);

        $reversedResponse = $this->get(route('attendance.history', [
            'date_from' => '2026-12-05',
            'date_to' => '2026-12-04',
        ]));
        $reversedResponse->assertStatus(200);
        $reversedResponse->assertSee('Zaki Lengkap');
        $reversedResponse->assertSee('Yanti Belum Pulang');

        $incompleteOnly = $this->get(route('attendance.history', ['status' => 'incomplete']));
        $incompleteOnly->assertStatus(200);
        $incompleteOnly->assertSee('Yanti Belum Pulang');
        $incompleteOnly->assertDontSee('Zaki Lengkap');

        $searchResponse = $this->get(route('attendance.history', ['search' => 'flt-01']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Zaki Lengkap');
        $searchResponse->assertDontSee('Yanti Belum Pulang');
    }

    public function test_home_site_filter_and_health_check_and_seed_idempotency(): void
    {
        $this->seed();
        $initialSites = Site::count();
        $initialEmployees = Employee::count();

        $this->seed();
        $this->assertSame($initialSites, Site::count());
        $this->assertSame($initialEmployees, Employee::count());

        $jakarta = Site::where('code', 'SITE-JKT')->firstOrFail();
        $filteredHome = $this->get(route('attendance.index', ['site_id' => $jakarta->id]));
        $filteredHome->assertStatus(200);
        $filteredHome->assertSee('Ahmad Fauzi');

        $this->get('/up')->assertStatus(200);
    }
}
