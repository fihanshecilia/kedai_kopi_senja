<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'manajer'],
            [
                'name' => 'Manajer Kedai Kopi Senja',
                'password' => Hash::make('manajerpunya'),
                'role' => 'manajer',
                'must_change_password' => false,
            ]
        );

        User::firstOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Kasir Kedai Kopi Senja',
                'password' => Hash::make('kasirpunya'),
                'role' => 'kasir',
                'must_change_password' => false,
            ]
        );
    }
}
