<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Owner OVI',
            'email' => 'owner@ovicafe.local',
            'password' => Hash::make('Owner123!'),
            'role' => 'OWNER',
            'permissions' => null,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Kasir Contoh',
            'email' => 'kasir@ovicafe.local',
            'password' => Hash::make('Kasir123!'),
            'role' => 'EMPLOYEE',
            'permissions' => [
                'dashboard.view', 'pos.use', 'orders.view', 'orders.manage',
                'tables.view', 'products.view', 'cash_shift.open', 'cash_shift.close',
            ],
            'is_active' => true,
        ]);
    }
}
