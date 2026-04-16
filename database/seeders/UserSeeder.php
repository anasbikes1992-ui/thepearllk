<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create primary admin (admin@pearl.lk)
        User::create([
            'name' => 'Pearl Admin',
            'email' => 'admin@pearl.lk',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now(),
            'email_verified_at' => now(),
            'phone' => '+94112345678',
            'preferred_language' => 'en',
            'preferred_currency' => 'LKR',
        ]);

        // Create admin users
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@pearlhub.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now(),
            'email_verified_at' => now(),
            'phone' => '+1234567890',
            'preferred_language' => 'en',
            'preferred_currency' => 'USD',
        ]);

        // Create test provider
        User::create([
            'name' => 'Test Provider',
            'email' => 'provider@pearlhub.com',
            'password' => Hash::make('password'),
            'role' => 'provider',
            'status' => 'active',
            'is_verified' => true,
            'verified_at' => now(),
            'email_verified_at' => now(),
            'phone' => '+1234567891',
            'preferred_language' => 'en',
            'preferred_currency' => 'USD',
            'bio' => 'Experienced service provider with 5+ years in the industry.',
        ]);

        // Create test customer
        User::create([
            'name' => 'Test Customer',
            'email' => 'customer@pearlhub.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone' => '+1234567892',
            'preferred_language' => 'en',
            'preferred_currency' => 'USD',
        ]);

        // Create 100 random customers
        User::factory()->customer()->count(100)->create();

        // Create 20 random verified providers
        User::factory()->provider()->count(20)->create();

        // Create 5 suspended users
        User::factory()->customer()->suspended()->count(5)->create();

        // Create 2 banned users
        User::factory()->customer()->banned()->count(2)->create();
    }
}
