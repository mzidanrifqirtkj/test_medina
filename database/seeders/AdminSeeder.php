<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [ 'name' => 'Admin Utama', 'email' => 'admin@antrian.com', 'password' => Hash::make('password'), 'is_active' => true ],
            [ 'name' => 'Operator 1', 'email' => 'operator1@antrian.com', 'password' => Hash::make('password'), 'is_active' => true ],
        ];

        foreach ($data as $item) {
            Admin::updateOrCreate([ 'email' => $item[ 'email' ] ], $item);
        }
    }
}
