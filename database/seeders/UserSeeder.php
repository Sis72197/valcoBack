<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Jose Octavio',
            'username' => 'Jose8vio',
            'email' => 'octavio.perez@corp-imt.com',
            'area' => 'TI',
            'title' => 'Desarrollador',
            'is_active' => true,
            'password' => Hash::make('123456'),
        ]);
    }
}