<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'manajer'],
            [
                'name' => 'Manajer Kedai Kopi Senja',
                'password' => Hash::make('manajerpunya'),
                'role' => 'manajer',
                'must_change_password' => false,
            ]
        );

        User::updateOrCreate(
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
