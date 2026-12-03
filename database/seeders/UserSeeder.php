<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates or updates local development and testing accounts.
     */
    public function run(): void
    {
        // Safety guard: only create predictable test accounts in local/testing environments.
        if (! app()->environment('local', 'testing')) {
            $this->command->warn('UserSeeder skipped: not in local or testing environment.');
            return;
        }

        // 1. Admin Account (Full access to Admin panel at /admin)
        $admin = User::firstOrNew(['email' => 'admin@alexa.test']);
        $admin->fill([
            'name' => 'Alexa Admin',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $admin->is_admin = true;
        $admin->save();

        // 2. Customer Account (Standard customer for catalog, cart, checkout)
        $customer = User::firstOrNew(['email' => 'customer@alexa.test']);
        $customer->fill([
            'name' => 'Alexa Customer',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $customer->is_admin = false;
        $customer->save();
    }
}

