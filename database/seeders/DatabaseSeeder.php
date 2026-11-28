<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['username' => 'superadmin'], [
            'name' => 'Superadmin HilalSmart',
            'email' => 'superadmin@smkplusalhilal.sch.id',
            'role' => User::ROLE_SUPERADMIN,
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
            'password' => 'password123',
            'password_plain' => 'password123',
        ]);
    }
}
