<?php

namespace Database\Seeders;

use App\Models\Site;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    /**
     * Seed the application's outsourcing placement sites.
     */
    public function run(): void
    {
        $sites = [
            [
                'code' => 'SITE-JKT',
                'name' => 'Menara Sudirman (Jakarta)',
                'location' => 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan',
                'shift_start' => '08:00:00',
                'shift_end' => '17:00:00',
                'is_active' => true,
            ],
            [
                'code' => 'SITE-SBY',
                'name' => 'Kawasan Industri Rungkut (Surabaya)',
                'location' => 'Jl. Rungkut Industri Raya No. 18, Surabaya',
                'shift_start' => '08:00:00',
                'shift_end' => '17:00:00',
                'is_active' => true,
            ],
        ];

        foreach ($sites as $site) {
            Site::updateOrCreate(
                ['code' => $site['code']],
                $site
            );
        }
    }
}
