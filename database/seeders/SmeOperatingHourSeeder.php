<?php

namespace Database\Seeders;

use App\Models\SmeListing;
use App\Models\SmeOperatingHour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class SmeOperatingHourSeeder extends Seeder
{
    public function run(): void
    {
        Log::info('SmeOperatingHourSeeder started');

        $smeListings = SmeListing::all();

        foreach ($smeListings as $smeListing) {
            $this->createOperatingHours($smeListing);
        }

        Log::info('SmeOperatingHourSeeder completed', [
            'sme_listings' => $smeListings->count(),
        ]);
    }

    private function createOperatingHours(SmeListing $smeListing): void
    {
        // Default template: Monday-Friday 9 AM - 6 PM, Saturday 10 AM - 2 PM, Sunday closed
        $schedule = [
            ['monday', '09:00', '18:00', false],
            ['tuesday', '09:00', '18:00', false],
            ['wednesday', '09:00', '18:00', false],
            ['thursday', '09:00', '18:00', false],
            ['friday', '09:00', '18:00', false],
            ['saturday', '10:00', '14:00', false],
            ['sunday', null, null, true],
        ];

        foreach ($schedule as [$dayOfWeek, $openTime, $closeTime, $isClosed]) {
            SmeOperatingHour::create([
                'sme_listing_id' => $smeListing->id,
                'day_of_week' => $dayOfWeek,
                'open_time' => $openTime,
                'close_time' => $closeTime,
                'is_closed' => $isClosed,
            ]);
        }

        Log::info('Created operating hours', ['sme_listing_id' => $smeListing->id]);
    }
}
