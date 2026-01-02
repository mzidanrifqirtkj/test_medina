<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [ 'name' => 'Layanan Umum', 'code' => 'A', 'description' => 'Layanan umum untuk semua jenis keperluan', 'is_active' => true ],
            [ 'name' => 'Layanan Khusus', 'code' => 'B', 'description' => 'Layanan khusus untuk keperluan tertentu', 'is_active' => true ],
            [ 'name' => 'Layanan Priority', 'code' => 'P', 'description' => 'Layanan prioritas untuk lansia dan disabilitas', 'is_active' => true ],
        ];

        foreach ($data as $item) {
            ServiceCategory::updateOrCreate([ 'code' => $item[ 'code' ] ], $item);
        }
    }
}
