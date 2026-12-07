<?php

namespace App\Console\Commands;

use App\Models\Site;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class SeedIfEmpty extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'app:seed-if-empty';

    /**
     * The console command description.
     */
    protected $description = 'Seed initial sites, fictional OS employees, and sample attendance logs only if no sites exist';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (Site::query()->exists()) {
            $this->info('Database already initialized. Skipping demo seeder.');

            return self::SUCCESS;
        }

        $this->call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        $this->info('Initial sites, employees, and sample attendance records seeded successfully.');

        return self::SUCCESS;
    }
}
