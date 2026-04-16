<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            VerticalSeeder::class,
            CategorySeeder::class,
            ListingSeeder::class,
            BookingSeeder::class,
            ReviewSeeder::class,
            PaymentSeeder::class,
            PayoutSeeder::class,
            ConversationSeeder::class,
            MessageSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
