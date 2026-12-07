<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@teluquest.test')],
            ['name' => env('ADMIN_NAME', 'Admin TeluQuest'), 'password' => env('ADMIN_PASSWORD', 'teluquest-admin')],
        );
    }
}
