<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $platformAdmin = User::query()->firstOrNew([
            'email' => 'admin@worksphere.test',
        ]);
        $platformAdmin->fill([
            'name' => 'Platform Admin',
            'job_title' => 'SaaS Platform Administrator',
            'timezone' => 'UTC',
            'password' => Hash::make('Password123!'),
        ]);
        $platformAdmin->email_verified_at ??= now();
        $platformAdmin->is_platform_admin = true;
        $platformAdmin->is_active = true;
        $platformAdmin->save();

        $demoMember = User::query()->firstOrNew([
            'email' => 'alex@worksphere.test',
        ]);
        $demoMember->fill([
            'name' => 'Alex Morgan',
            'job_title' => 'Engineering Lead',
            'timezone' => 'America/New_York',
            'password' => Hash::make('Password123!'),
        ]);
        $demoMember->email_verified_at ??= now();
        $demoMember->is_platform_admin = false;
        $demoMember->is_active = true;
        $demoMember->save();
    }
}
