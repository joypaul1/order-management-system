<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Identity\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => 'admin'],
            ['name' => 'Manager',       'slug' => 'manager'],
            ['name' => 'Customer',      'slug' => 'customer'],
        ];

        foreach ($roles as $data) {
            Role::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name'      => $data['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
