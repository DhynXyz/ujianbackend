<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('admins')->insertOrIgnore([
            [
                'username'      => 'admin',
                'password_hash' => Hash::make('admin123'),
                'role'          => 'admin',
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
        ]);

        $this->command->info('✅ Admin default dibuat: username=admin, password=admin123');
        $this->command->warn('⚠️  Harap ganti password admin setelah pertama kali login!');
    }
}
