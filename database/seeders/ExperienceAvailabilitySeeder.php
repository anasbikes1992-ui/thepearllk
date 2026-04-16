<?php

namespace Database\Seeders;

use App\Models\ExperienceAvailability;
use App\Models\ExperienceListing;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class ExperienceAvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        Log::info('ExperienceAvailabilitySeeder started');

        $experiences = ExperienceListing::all();

        foreach ($experiences as $experience) {
            $this->generateAvailability($experience);
        }

        Log::info('ExperienceAvailabilitySeeder completed', [
            'experiences' => $experiences->count(),
        ]);
    }

    private function generateAvailability(ExperienceListing $experience): void
    {
        $availableDays = $experience->available_days ?? [];
        $durationMinutes = $experience->duration_minutes ?? 120;
        $maxParticipants = $experience->max_group_size ?? 10;

        // Generate 90 days of slots
        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays(90);

        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $dayOfWeek = strtolower($currentDate->format('l'));

            // Check if this day is available
            if (in_array($dayOfWeek, $availableDays)) {
                // Create 3 time slots per day
                $timeSlots = [
                    ['09:00', '09:00 AM - Morning'],
                    ['14:00', '02:00 PM - Afternoon'],
                    ['18:00', '06:00 PM - Evening'],
                ];

                foreach ($timeSlots as [$time, $label]) {
                    $slotDateTime = Carbon::parse($currentDate->format('Y-m-d') . ' ' . $time);

                    // Skip past time slots
                    if ($slotDateTime->isPast()) {
                        continue;
                    }

                    ExperienceAvailability::create([
                        'experience_listing_id' => $experience->id,
                        'date' => $currentDate->format('Y-m-d'),
                        'start_time' => $time,
                        'end_time' => $slotDateTime->copy()->addMinutes($durationMinutes)->format('H:i'),
                        'max_participants' => $maxParticipants,
                        'available_spots' => $maxParticipants,
                        'price_per_person' => $experience->price_per_person,
                        'status' => 'available',
                    ]);
                }
            }

            $currentDate->addDay();
        }

        Log::info('Generated availability slots', [
            'experience_id' => $experience->id,
            'days' => 90,
        ]);
    }
}
