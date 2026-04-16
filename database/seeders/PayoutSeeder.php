<?php

namespace Database\Seeders;

use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Seeder;

class PayoutSeeder extends Seeder
{
    public function run(): void
    {
        $providers = User::where('role', 'provider')->get();
        
        if ($providers->isEmpty()) {
            $this->command->warn('No providers found.');
            return;
        }

        foreach ($providers as $provider) {
            // Each provider gets 2-5 payouts with various statuses
            $payoutCount = rand(2, 5);
            
            for ($i = 0; $i < $payoutCount; $i++) {
                $status = $this->getRandomStatus();
                
                match($status) {
                    'pending' => Payout::factory()->pending()->create(['user_id' => $provider->id]),
                    'approved' => Payout::factory()->approved()->create(['user_id' => $provider->id]),
                    'processing' => Payout::factory()->processing()->create(['user_id' => $provider->id]),
                    'completed' => Payout::factory()->completed()->create(['user_id' => $provider->id]),
                    'rejected' => Payout::factory()->rejected()->create(['user_id' => $provider->id]),
                };
            }
        }
    }

    private function getRandomStatus(): string
    {
        $statuses = [
            'pending' => 20,    // 20%
            'approved' => 15,   // 15%
            'processing' => 10, // 10%
            'completed' => 50,  // 50%
            'rejected' => 5,    // 5%
        ];

        $random = rand(1, 100);
        $cumulative = 0;

        foreach ($statuses as $status => $percentage) {
            $cumulative += $percentage;
            if ($random <= $cumulative) {
                return $status;
            }
        }

        return 'completed';
    }
}
