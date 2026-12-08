<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $domain = User::normalizeAdminDomain();
        if ($domain === '') {
            throw new RuntimeException('ADMIN_EMAIL_DOMAIN wajib dikonfigurasi.');
        }

        $configuredEmail = trim((string) config('auth.admin_email'));
        $email = $configuredEmail !== '' ? strtolower($configuredEmail) : 'admin@'.$domain;

        if (! User::emailHasAdminDomain($email)) {
            throw new RuntimeException("Email admin [{$email}] harus menggunakan domain [{$domain}].");
        }

        $plainPassword = (string) config('auth.admin_password');
        if ($plainPassword === '') {
            $plainPassword = Str::random(32);
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->forceFill([
            'name' => 'Admin Cipta Jaya Printing',
            'email' => $email,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'password' => Hash::make($plainPassword),
        ])->save();
    }
}
