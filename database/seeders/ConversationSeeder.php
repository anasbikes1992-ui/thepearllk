<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Listing;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->take(20)->get();
        $providers = User::where('role', 'provider')->get();
        $listings = Listing::where('status', 'active')->get();
        
        if ($customers->isEmpty() || $providers->isEmpty() || $listings->isEmpty()) {
            $this->command->warn('Not enough users or listings to create conversations.');
            return;
        }

        // Create 30 conversations between customers and providers
        for ($i = 0; $i < 30; $i++) {
            Conversation::factory()->create([
                'listing_id' => $listings->random()->id,
                'sender_id' => $customers->random()->id,
                'receiver_id' => $providers->random()->id,
            ]);
        }

        // Create 5 archived conversations
        Conversation::factory()->archived()->count(5)->create();
    }
}
