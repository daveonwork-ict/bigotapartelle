<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('users')->insert([
            'first_name'     => 'System',
            'last_name'      => 'Admin',
            'email'          => 'idavebalatbat@gmail.com',
            'password'       => Hash::make('password123'), // 🔑 change later
            'contact_number' => '09152113432',
            'status'         => 1,
            'role'           => USER_ROLE_ADMIN,
            'created_by'     => null,
            'email_verified_at' => now(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }
}
