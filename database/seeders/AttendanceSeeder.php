<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Seed historical sample attendance logs (past 3 days, leaving today open for live testing).
     */
    public function run(): void
    {
        $employees = Employee::with('site')->orderBy('employee_code')->get();
        $today = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->startOfDay();

        $dayOffsets = [3, 2, 1];

        foreach ($dayOffsets as $daysAgo) {
            $date = $today->copy()->subDays($daysAgo);
            $dateString = $date->toDateString();

            foreach ($employees as $index => $employee) {
                // Skip one employee on daysAgo == 2 to keep sample data realistic
                if ($daysAgo === 2 && $employee->employee_code === 'OS-004') {
                    continue;
                }

                $inMinute = 45 + (($index * 4 + $daysAgo * 3) % 15);
                $inHour = $inMinute >= 60 ? 8 : 7;
                $inMinute = $inMinute % 60;
                $checkIn = $date->copy()->setTime($inHour, $inMinute, ($index * 11) % 60);

                // Leave one record from yesterday without check_out to showcase "Belum Pulang" status
                $isIncompleteYesterday = $daysAgo === 1 && $employee->employee_code === 'OS-007';

                $checkOut = $isIncompleteYesterday
                    ? null
                    : $date->copy()->setTime(17, ($index * 5 + $daysAgo * 2) % 30, ($index * 13) % 60);

                Attendance::firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'attendance_date' => $dateString,
                    ],
                    [
                        'site_id' => $employee->site_id,
                        'check_in_at' => $checkIn,
                        'check_out_at' => $checkOut,
                        'notes' => $isIncompleteYesterday ? 'Shift malam lanjutan / belum absen pulang' : null,
                    ]
                );
            }
        }
    }
}
