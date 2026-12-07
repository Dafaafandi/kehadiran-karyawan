<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceValidationException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Site;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {
    }

    /**
     * Display the daily check-in / check-out kiosk and today's attendance board.
     */
    public function index(Request $request): View
    {
        $now = $this->attendanceService->now();
        $today = $now->toDateString();

        $sites = Site::query()
            ->active()
            ->orderBy('name')
            ->get();

        $selectedSiteId = $request->integer('site_id') ?: null;

        $employees = Employee::query()
            ->active()
            ->with('site')
            ->orderBy('employee_code')
            ->get();

        $todayAttendances = Attendance::query()
            ->whereDate('attendance_date', $today)
            ->get()
            ->keyBy('employee_id');

        $boardEmployees = $selectedSiteId
            ? $employees->where('site_id', $selectedSiteId)->values()
            : $employees;

        $checkedInCount = $employees->filter(
            fn (Employee $emp): bool => isset($todayAttendances[$emp->id]) && $todayAttendances[$emp->id]->check_in_at !== null
        )->count();

        $checkedOutCount = $employees->filter(
            fn (Employee $emp): bool => isset($todayAttendances[$emp->id]) && $todayAttendances[$emp->id]->check_out_at !== null
        )->count();

        $employeePayloads = $employees->mapWithKeys(function (Employee $emp) use ($todayAttendances): array {
            /** @var Attendance|null $att */
            $att = $todayAttendances->get($emp->id);

            return [
                $emp->id => [
                    'id' => $emp->id,
                    'code' => $emp->employee_code,
                    'name' => $emp->full_name,
                    'position' => $emp->position ?: 'Staff OS',
                    'site_id' => $emp->site_id,
                    'site_name' => $emp->site?->name ?? '-',
                    'site_location' => $emp->site?->location ?? '-',
                    'check_in' => $att?->check_in_at?->format('H:i:s'),
                    'check_out' => $att?->check_out_at?->format('H:i:s'),
                    'status' => $att
                        ? ($att->check_out_at ? 'checked_out' : 'checked_in')
                        : 'not_checked_in',
                ],
            ];
        });

        return view('attendance.index', [
            'now' => $now,
            'sites' => $sites,
            'selectedSiteId' => $selectedSiteId,
            'employees' => $employees,
            'boardEmployees' => $boardEmployees,
            'todayAttendances' => $todayAttendances,
            'employeePayloads' => $employeePayloads,
            'stats' => [
                'total_employees' => $employees->count(),
                'total_sites' => $sites->count(),
                'checked_in' => $checkedInCount,
                'checked_out' => $checkedOutCount,
                'on_duty' => max(0, $checkedInCount - $checkedOutCount),
                'not_checked_in' => max(0, $employees->count() - $checkedInCount),
            ],
        ]);
    }

    /**
     * Handle check-in or check-out form submission.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'action' => ['required', 'in:check_in,check_out'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'employee_id.required' => 'Silakan pilih karyawan dari daftar terlebih dahulu.',
            'employee_id.exists' => 'Data karyawan yang dipilih tidak ditemukan.',
            'action.required' => 'Silakan pilih aksi absen masuk atau absen pulang.',
            'action.in' => 'Aksi absensi tidak dikenali.',
            'notes.max' => 'Catatan maksimal 255 karakter.',
        ]);

        $employeeId = (int) $validated['employee_id'];
        $notes = $validated['notes'] ?? null;

        try {
            if ($validated['action'] === 'check_in') {
                $attendance = $this->attendanceService->recordCheckIn($employeeId, $notes);
                $message = "Absen masuk berhasil: {$attendance->employee->full_name} ({$attendance->site->name}) pada {$attendance->formatted_date} pukul {$attendance->check_in_at->format('H:i:s')} WIB.";
            } else {
                $attendance = $this->attendanceService->recordCheckOut($employeeId, $notes);
                $message = "Absen pulang berhasil: {$attendance->employee->full_name} ({$attendance->site->name}) pada {$attendance->formatted_date} pukul {$attendance->check_out_at->format('H:i:s')} WIB.";
            }

            return redirect()
                ->route('attendance.index', array_filter([
                    'site_id' => $request->input('filter_site_id'),
                ]))
                ->with('success', $message)
                ->with('selected_employee_id', $attendance->employee_id);
        } catch (AttendanceValidationException $exception) {
            return redirect()
                ->route('attendance.index', array_filter([
                    'site_id' => $request->input('filter_site_id'),
                ]))
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    /**
     * Display attendance history logs and recap summary with date and site filters.
     */
    public function history(Request $request): View
    {
        $filters = $this->extractHistoryFilters($request);

        $query = $this->attendanceService->buildFilteredHistoryQuery($filters);
        $allMatchingRecords = (clone $query)->get();
        $attendances = $query->paginate(15)->withQueryString();

        $recap = $this->attendanceService->buildRecapSummary($allMatchingRecords);

        $sites = Site::query()->orderBy('name')->get();
        $employees = Employee::query()->with('site')->orderBy('employee_code')->get();

        return view('attendance.history', [
            'attendances' => $attendances,
            'recap' => $recap,
            'sites' => $sites,
            'employees' => $employees,
            'filters' => $filters,
            'todayDate' => $this->attendanceService->now()->toDateString(),
            'sevenDaysAgoDate' => $this->attendanceService->now()->subDays(6)->toDateString(),
            'monthStartDate' => $this->attendanceService->now()->startOfMonth()->toDateString(),
        ]);
    }

    /**
     * Export filtered attendance history as a UTF-8 CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->extractHistoryFilters($request);
        $records = $this->attendanceService->buildFilteredHistoryQuery($filters)->get();

        $filename = 'rekap-absensi-os-'.$this->attendanceService->now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');

            // Write UTF-8 BOM for proper Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal',
                'ID Karyawan',
                'Nama Lengkap',
                'Jabatan',
                'Site Penempatan',
                'Jam Masuk (WIB)',
                'Jam Pulang (WIB)',
                'Durasi Kerja',
                'Status',
                'Catatan',
            ]);

            foreach ($records as $record) {
                fputcsv($handle, [
                    $record->attendance_date,
                    $record->employee?->employee_code ?? '-',
                    $record->employee?->full_name ?? '-',
                    $record->employee?->position ?? '-',
                    $record->site?->name ?? '-',
                    $record->check_in_at?->format('H:i:s') ?? '-',
                    $record->check_out_at?->format('H:i:s') ?? '-',
                    $record->duration_label,
                    $record->status_label,
                    $record->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Validate and normalize history filter parameters.
     *
     * @return array<string, mixed>
     */
    private function extractHistoryFilters(Request $request): array
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'site_id' => ['nullable', 'integer', 'exists:sites,id'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'status' => ['nullable', 'in:all,complete,incomplete'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $dateFrom = $validated['date_from'] ?? ($validated['date'] ?? null);
        $dateTo = $validated['date_to'] ?? ($validated['date'] ?? null);

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'site_id' => $validated['site_id'] ?? null,
            'employee_id' => $validated['employee_id'] ?? null,
            'status' => $validated['status'] ?? 'all',
            'search' => $validated['search'] ?? null,
        ];
    }
}
