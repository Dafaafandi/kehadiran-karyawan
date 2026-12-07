<?php

namespace App\Services;

use App\Exceptions\AttendanceValidationException;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Get the current timestamp in the configured application timezone.
     */
    public function now(): Carbon
    {
        return Carbon::now(config('app.timezone', 'Asia/Jakarta'));
    }

    /**
     * Record a check-in for an active employee on today's date.
     *
     * @throws AttendanceValidationException
     */
    public function recordCheckIn(int $employeeId, ?string $notes = null): Attendance
    {
        $now = $this->now();
        $today = $now->toDateString();
        $cleanNotes = $this->normalizeNotes($notes);

        try {
            return DB::transaction(function () use ($employeeId, $now, $today, $cleanNotes): Attendance {
                $employee = $this->findActiveEmployeeForUpdate($employeeId);

                $existing = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $today)
                    ->lockForUpdate()
                    ->first();

                if ($existing && $existing->check_in_at !== null) {
                    throw new AttendanceValidationException(
                        "{$employee->full_name} ({$employee->employee_code}) sudah melakukan absen masuk hari ini pada pukul {$existing->check_in_at->format('H:i:s')} WIB."
                    );
                }

                if ($existing) {
                    $existing->update([
                        'site_id' => $employee->site_id,
                        'check_in_at' => $now,
                        'notes' => $cleanNotes ?? $existing->notes,
                    ]);

                    return $existing->fresh(['employee', 'site']);
                }

                $attendance = Attendance::create([
                    'employee_id' => $employee->id,
                    'site_id' => $employee->site_id,
                    'attendance_date' => $today,
                    'check_in_at' => $now,
                    'notes' => $cleanNotes,
                ]);

                return $attendance->load(['employee', 'site']);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw new AttendanceValidationException(
                    'Karyawan ini sudah tercatat melakukan absen masuk hari ini.'
                );
            }

            throw $exception;
        }
    }

    /**
     * Record a check-out for an active employee who has already checked in today.
     *
     * @throws AttendanceValidationException
     */
    public function recordCheckOut(int $employeeId, ?string $notes = null): Attendance
    {
        $now = $this->now();
        $today = $now->toDateString();
        $cleanNotes = $this->normalizeNotes($notes);

        return DB::transaction(function () use ($employeeId, $now, $today, $cleanNotes): Attendance {
            $employee = $this->findActiveEmployeeForUpdate($employeeId);

            $attendance = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $attendance || $attendance->check_in_at === null) {
                throw new AttendanceValidationException(
                    "{$employee->full_name} ({$employee->employee_code}) belum melakukan absen masuk hari ini. Silakan lakukan absen masuk terlebih dahulu."
                );
            }

            if ($attendance->check_out_at !== null) {
                throw new AttendanceValidationException(
                    "{$employee->full_name} ({$employee->employee_code}) sudah melakukan absen pulang hari ini pada pukul {$attendance->check_out_at->format('H:i:s')} WIB."
                );
            }

            $mergedNotes = $attendance->notes;
            if ($cleanNotes !== null) {
                $mergedNotes = $mergedNotes
                    ? "{$mergedNotes} | Pulang: {$cleanNotes}"
                    : $cleanNotes;
            }

            $attendance->update([
                'check_out_at' => $now,
                'notes' => $mergedNotes !== null ? mb_substr($mergedNotes, 0, 255) : null,
            ]);

            return $attendance->fresh(['employee', 'site']);
        });
    }

    /**
     * Build the filtered query for attendance history and CSV export.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildFilteredHistoryQuery(array $filters): Builder
    {
        $query = Attendance::query()
            ->with(['employee', 'site'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_at')
            ->orderByDesc('id');

        if (! empty($filters['date_from'])) {
            $query->whereDate('attendance_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('attendance_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['site_id'])) {
            $query->where('site_id', (int) $filters['site_id']);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', (int) $filters['employee_id']);
        }

        if (! empty($filters['status'])) {
            if ($filters['status'] === 'complete') {
                $query->whereNotNull('check_in_at')->whereNotNull('check_out_at');
            } elseif ($filters['status'] === 'incomplete') {
                $query->whereNotNull('check_in_at')->whereNull('check_out_at');
            }
        }

        if (! empty($filters['search'])) {
            $term = '%'.mb_strtolower(trim((string) $filters['search'])).'%';
            $query->whereHas('employee', function (Builder $employeeQuery) use ($term): void {
                $employeeQuery->whereRaw('LOWER(full_name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(employee_code) LIKE ?', [$term]);
            });
        }

        return $query;
    }

    /**
     * Summarize filtered attendance records for the recap dashboard and tables.
     *
     * @param  Collection<int, Attendance>  $records
     * @return array<string, mixed>
     */
    public function buildRecapSummary(Collection $records): array
    {
        $totalRecords = $records->count();
        $completeCount = $records->filter(
            fn (Attendance $item): bool => $item->check_in_at !== null && $item->check_out_at !== null
        )->count();
        $incompleteCount = $records->filter(
            fn (Attendance $item): bool => $item->check_in_at !== null && $item->check_out_at === null
        )->count();
        $totalMinutes = $records->sum(fn (Attendance $item): int => $item->duration_minutes ?? 0);

        $perEmployee = $records
            ->groupBy('employee_id')
            ->map(function (Collection $items): array {
                /** @var Attendance $first */
                $first = $items->first();
                $minutes = $items->sum(fn (Attendance $item): int => $item->duration_minutes ?? 0);

                return [
                    'employee_code' => $first->employee?->employee_code ?? '-',
                    'full_name' => $first->employee?->full_name ?? '-',
                    'position' => $first->employee?->position ?? '-',
                    'site_name' => $first->site?->name ?? '-',
                    'total_days' => $items->count(),
                    'complete_days' => $items->filter(fn (Attendance $item): bool => $item->check_out_at !== null)->count(),
                    'incomplete_days' => $items->filter(fn (Attendance $item): bool => $item->check_out_at === null)->count(),
                    'total_minutes' => $minutes,
                    'total_duration_label' => $this->formatDuration($minutes),
                ];
            })
            ->sortBy('employee_code')
            ->values();

        $perSite = $records
            ->groupBy('site_id')
            ->map(function (Collection $items): array {
                /** @var Attendance $first */
                $first = $items->first();

                return [
                    'site_name' => $first->site?->name ?? '-',
                    'site_code' => $first->site?->code ?? '-',
                    'total_records' => $items->count(),
                    'complete_records' => $items->filter(fn (Attendance $item): bool => $item->check_out_at !== null)->count(),
                    'incomplete_records' => $items->filter(fn (Attendance $item): bool => $item->check_out_at === null)->count(),
                    'unique_employees' => $items->pluck('employee_id')->unique()->count(),
                ];
            })
            ->sortBy('site_name')
            ->values();

        return [
            'total_records' => $totalRecords,
            'complete_count' => $completeCount,
            'incomplete_count' => $incompleteCount,
            'total_duration_label' => $this->formatDuration($totalMinutes),
            'per_employee' => $perEmployee,
            'per_site' => $perSite,
        ];
    }

    /**
     * Format minutes into a concise Indonesian duration label.
     */
    public function formatDuration(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0j 0m';
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        return "{$hours}j {$remaining}m";
    }

    /**
     * Fetch an active employee row locked for update inside a transaction.
     *
     * @throws AttendanceValidationException
     */
    private function findActiveEmployeeForUpdate(int $employeeId): Employee
    {
        $employee = Employee::query()
            ->with('site')
            ->where('id', $employeeId)
            ->lockForUpdate()
            ->first();

        if (! $employee || ! $employee->is_active) {
            throw new AttendanceValidationException('Karyawan tidak ditemukan atau sedang nonaktif.');
        }

        return $employee;
    }

    private function normalizeNotes(?string $notes): ?string
    {
        if ($notes === null) {
            return null;
        }

        $trimmed = trim($notes);

        return $trimmed === '' ? null : $trimmed;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
