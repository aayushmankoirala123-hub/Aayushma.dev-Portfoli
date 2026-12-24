<?php

namespace Database\Seeders;

use App\Models\LabPrint;
use Illuminate\Database\Seeder;

class LabPrintSeeder extends Seeder
{
    /**
     * Optional sample orders for practicing with the desk on a local database.
     * This seeder is deliberately separate from the default database setup.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        LabPrint::factory()->create(['report' => 'Sample database lab', 'copies' => 2]);
        LabPrint::factory()->create(['report' => 'Expired sample', 'expires_at' => now()->subDay()]);
        LabPrint::factory()->create(['report' => 'Collected sample', 'price_rupees' => 200, 'redeemed_at' => now()]);
    }
}
