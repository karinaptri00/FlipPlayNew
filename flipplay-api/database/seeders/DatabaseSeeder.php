<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Budi', 'budi@example.com', 'user'],
            ['Sari', 'sari@example.com', 'creator'],
            ['Dodi', 'dodi@example.com', 'creator'],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill(['name' => $name, 'password' => 'password123', 'role' => $role])->save();
        }
    }
}
