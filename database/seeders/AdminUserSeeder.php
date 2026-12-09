<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Создаёт (или обновляет) администратора из ADMIN_EMAIL / ADMIN_PASSWORD.
     */
    public function run(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL или ADMIN_PASSWORD не заданы в .env — администратор не создан.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);

        if (! $admin->exists) {
            $admin->name = config('app.admin.name');
        }

        $admin->password = $password;
        $admin->role = UserRole::Admin;
        $admin->email_verified_at ??= now();
        $admin->save();

        $this->command?->info("Администратор {$email} готов.");
    }
}
