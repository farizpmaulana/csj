<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    /**
     * Seed the initial CMS administrator account without deleting existing users.
     */
    public function run(): void
    {
        $email = (string) env('ADMIN_SEED_EMAIL', 'admin@csj.com');
        $password = env('ADMIN_SEED_PASSWORD');

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => filled($password)
                    ? Hash::make((string) $password)
                    : '$2y$12$q3C7uZb1WubjBBYtn1/nDuAeTtw/he2OE/dCEv2wmEU46LwZp8h7q',
                'is_admin' => true,
            ],
        );
        User::query()->firstOrCreate([
            'email' => 'safitriana@csj.com',
        ], [
            'name' => 'Safitriana',
            'password' => 'y$Mk7IE1i4o7X78Aez4Y.GH./UHToo0.vSCp09d9.zyjw3nBsZ1ItAq',
            'is_admin' => true,
        ]);
    }
}
