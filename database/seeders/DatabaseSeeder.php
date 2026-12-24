<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed                     -> creates the Super Admin account only
     * php artisan db:seed --class=DemoSeeder  -> adds demo staff, properties, clients etc. (for training)
     */
    public function run()
    {
        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Super Admin',
            'email' => 'admin@spacepm.local',
            'role' => 'super_admin',
            'designation' => 'Managing Director',
            'joining_date' => now()->toDateString(),
            'is_active' => true,
            'password' => Hash::make('Admin@123'),
        ]);

        $this->command?->info('Super Admin created -> username: admin  password: Admin@123  (change it after first login!)');
    }
}
