<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;


class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminPassword = env('SEED_ADMIN_PASSWORD');
        if (!$adminPassword && !app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Set SEED_ADMIN_PASSWORD before seeding the admin account.');
        }
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => bcrypt($adminPassword ?: '123456'),
            'type' => 'admin',
            'username' => 'admin',
        ]);

        $this->call(General_Setting_Seeder::class);
        $this->call(ContentSeeder::class);
        $this->call(AttributeInputSeeder::class);

        $this->call([
            DaynamicFieldsSeeder::class,
        ]);

    }
}
