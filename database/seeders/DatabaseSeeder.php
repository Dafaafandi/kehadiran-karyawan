<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $jakarta = Site::updateOrCreate(
            ['code' => 'SITE-JKT'],
            [
                'name' => 'Menara Sudirman (Jakarta)',
                'location' => 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan',
                'shift_start' => '08:00:00',
                'shift_end' => '17:00:00',
                'is_active' => true,
            ]
        );

        $surabaya = Site::updateOrCreate(
            ['code' => 'SITE-SBY'],
            [
                'name' => 'Kawasan Industri Rungkut (Surabaya)',
                'location' => 'Jl. Rungkut Industri Raya No. 18, Surabaya',
                'shift_start' => '08:00:00',
                'shift_end' => '17:00:00',
                'is_active' => true,
            ]
        );

        $seedEmployees = [
            ['OS-001', 'Ahmad Fauzi', 'Security', $jakarta->id],
            ['OS-002', 'Siti Rahmawati', 'Cleaning Service', $jakarta->id],
            ['OS-003', 'Budi Santoso', 'Front Desk', $jakarta->id],
            ['OS-004', 'Dewi Lestari', 'Administrasi Lapangan', $jakarta->id],
            ['OS-005', 'Rizky Pratama', 'Teknisi Maintenance', $surabaya->id],
            ['OS-006', 'Putri Wulandari', 'Operator Gudang', $surabaya->id],
            ['OS-007', 'Hendra Wijaya', 'Security', $surabaya->id],
            ['OS-008', 'Nadia Kusuma', 'Cleaning Service', $surabaya->id],
        ];

        $employees = collect($seedEmployees)->map(function (array $row): Employee {
            return Employee::updateOrCreate(
                ['employee_code' => $row[0]],
                [
                    'full_name' => $row[1],
                    'position' => $row[2],
                    'site_id' => $row[3],
                    'is_active' => true,
                ]
            );
        });

        $today = Carbon::now(config('app.timezone', 'Asia/Jakarta'))->startOfDay();

        foreach ([3, 2, 1] as $daysAgo) {
            $date = $today->copy()->subDays($daysAgo);
            $dateString = $date->toDateString();

            foreach ($employees as $index => $employee) {
                if ($daysAgo === 2 && $employee->employee_code === 'OS-004') {
                    continue;
                }

                $inMinute = 45 + (($index * 4 + $daysAgo * 3) % 15);
                $inHour = $inMinute >= 60 ? 8 : 7;
                $checkIn = $date->copy()->setTime($inHour, $inMinute % 60, ($index * 11) % 60);

                $isIncomplete = $daysAgo === 1 && $employee->employee_code === 'OS-007';
                $checkOut = $isIncomplete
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
                        'notes' => $isIncomplete ? 'Shift malam lanjutan / belum absen pulang' : null,
                    ]
                );
            }
        }
    }
}
