<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Site;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Seed fictional outsourcing (OS) employees across 2 sites.
     */
    public function run(): void
    {
        $jakarta = Site::where('code', 'SITE-JKT')->firstOrFail();
        $surabaya = Site::where('code', 'SITE-SBY')->firstOrFail();

        $employees = [
            [
                'employee_code' => 'OS-001',
                'full_name' => 'Ahmad Fauzi',
                'position' => 'Security',
                'site_id' => $jakarta->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-002',
                'full_name' => 'Siti Rahmawati',
                'position' => 'Cleaning Service',
                'site_id' => $jakarta->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-003',
                'full_name' => 'Budi Santoso',
                'position' => 'Front Desk',
                'site_id' => $jakarta->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-004',
                'full_name' => 'Dewi Lestari',
                'position' => 'Administrasi Lapangan',
                'site_id' => $jakarta->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-005',
                'full_name' => 'Rizky Pratama',
                'position' => 'Teknisi Maintenance',
                'site_id' => $surabaya->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-006',
                'full_name' => 'Putri Wulandari',
                'position' => 'Operator Gudang',
                'site_id' => $surabaya->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-007',
                'full_name' => 'Hendra Wijaya',
                'position' => 'Security',
                'site_id' => $surabaya->id,
                'is_active' => true,
            ],
            [
                'employee_code' => 'OS-008',
                'full_name' => 'Nadia Kusuma',
                'position' => 'Cleaning Service',
                'site_id' => $surabaya->id,
                'is_active' => true,
            ],
        ];

        foreach ($employees as $employee) {
            Employee::updateOrCreate(
                ['employee_code' => $employee['employee_code']],
                $employee
            );
        }
    }
}
