<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure roles already seeded
        $adminRole = Role::where('slug', 'admin')->first();
        $managerRole = Role::where('slug', 'manager')->first();
        $customerRole = Role::where('slug', 'customer')->first();

        // Admin user
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'      => 'Super Admin',
                'password'  => Hash::make('password'), // change in prod
                'is_active' => true,
            ]
        );

        if ($adminRole) {
            $admin->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        // Example manager
        $manager = User::updateOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name'      => 'Demo Manager',
                'password'  => Hash::make('password'),
                'is_active' => true,
            ]
        );
        if ($managerRole) {
            $manager->roles()->syncWithoutDetaching([$managerRole->id]);
        }

        // Example customer
        $customer = User::updateOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name'      => 'Demo Customer',
                'password'  => Hash::make('password'),
                'is_active' => true,
            ]
        );
        if ($customerRole) {
            $customer->roles()->syncWithoutDetaching([$customerRole->id]);
        }
    }
}
