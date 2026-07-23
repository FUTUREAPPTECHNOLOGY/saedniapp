<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $admin = User::firstOrCreate(
            ['email' => 'admin@saadny.com'],
            [
                'name'     => 'Admin',
                'email'    => 'admin@saadny.com',
                'password' => Hash::make('password'),
                'status'   => 'active',
            ]
        );

        $admin->assignRole($role);
    }
}
