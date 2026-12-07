<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Site;
use App\Services\AttendanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {
    }

    /**
     * Display the employee directory and placement sites.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $siteId = $validated['site_id'] ?? null;
        $search = $validated['search'] ?? null;

        $query = Employee::query()
            ->with('site')
            ->orderByDesc('is_active')
            ->orderBy('employee_code');

        if ($siteId) {
            $query->where('site_id', (int) $siteId);
        }

        if ($search) {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->whereRaw('LOWER(full_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(employee_code) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(position, \'\')) LIKE ?', [$term]);
            });
        }

        $employees = $query->get();

        $sites = Site::query()
            ->withCount(['employees' => fn (Builder $q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $today = $this->attendanceService->now()->toDateString();
        $todayAttendances = Attendance::query()
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('employee_id');

        return view('employees.index', [
            'employees' => $employees,
            'sites' => $sites,
            'todayAttendances' => $todayAttendances,
            'filters' => [
                'site_id' => $siteId,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Store a newly registered outsourcing employee.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'employee_code' => strtoupper(trim((string) $request->input('employee_code'))),
            'full_name' => trim((string) $request->input('full_name')),
            'position' => trim((string) $request->input('position')),
        ]);

        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'],
            'full_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
        ], [
            'employee_code.required' => 'ID karyawan wajib diisi.',
            'employee_code.unique' => 'ID karyawan sudah terdaftar. Gunakan ID lain.',
            'full_name.required' => 'Nama lengkap karyawan wajib diisi.',
            'site_id.required' => 'Lokasi penempatan (site) wajib dipilih.',
            'site_id.exists' => 'Site penempatan tidak valid.',
        ]);

        $employee = Employee::create([
            'employee_code' => $validated['employee_code'],
            'full_name' => $validated['full_name'],
            'position' => $validated['position'] !== '' ? $validated['position'] : null,
            'site_id' => (int) $validated['site_id'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('employees.index')
            ->with('success', "Karyawan {$employee->full_name} ({$employee->employee_code}) berhasil ditambahkan.");
    }

    /**
     * Update an employee's placement site, details, or active status.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $request->merge([
            'employee_code' => strtoupper(trim((string) $request->input('employee_code', $employee->employee_code))),
            'full_name' => trim((string) $request->input('full_name', $employee->full_name)),
            'position' => trim((string) $request->input('position', (string) $employee->position)),
        ]);

        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($employee->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'is_active' => ['required', 'boolean'],
        ], [
            'employee_code.required' => 'ID karyawan wajib diisi.',
            'employee_code.unique' => 'ID karyawan sudah digunakan karyawan lain.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'site_id.required' => 'Lokasi site wajib dipilih.',
        ]);

        $employee->update([
            'employee_code' => $validated['employee_code'],
            'full_name' => $validated['full_name'],
            'position' => $validated['position'] !== '' ? $validated['position'] : null,
            'site_id' => (int) $validated['site_id'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('employees.index')
            ->with('success', "Data {$employee->full_name} ({$employee->employee_code}) berhasil diperbarui.");
    }
}
