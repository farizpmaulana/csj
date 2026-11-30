<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersTableSeeder extends Seeder
{
    /**
     * Seed CMS accounts from configuration without storing static hashes in code.
     */
    public function run(): void
    {
        $email = trim((string) config('auth.seed.email', 'admin@example.com'));
        $password = config('auth.seed.password');

        $existingAdmin = User::query()->where('email', $email)->first();

        if ($existingAdmin) {
            $existingAdmin->forceFill([
                'is_admin' => true,
                'is_super_admin' => true,
            ])->save();
        } else {
            $plainPassword = filled($password) ? (string) $password : Str::password(20);

            User::query()->create([
                'name' => 'Administrator',
                'email' => $email,
                'password' => Hash::make($plainPassword),
                'is_admin' => true,
                'is_super_admin' => true,
            ]);

            if (blank($password)) {
                $this->command?->warn("ADMIN_SEED_PASSWORD is not set. Generated one-time password for [{$email}]: {$plainPassword}");
            }
        }

        $staffEmail = trim((string) config('auth.seed.staff_email', ''));
        $staffPassword = config('auth.seed.staff_password');

        if ($staffEmail !== '' && filled($staffPassword)) {
            User::query()->firstOrCreate(
                ['email' => $staffEmail],
                [
                    'name' => (string) config('auth.seed.staff_name', 'Content Editor'),
                    'password' => Hash::make((string) $staffPassword),
                    'is_admin' => true,
                    'is_super_admin' => false,
                ],
            );
        }
    }
}
