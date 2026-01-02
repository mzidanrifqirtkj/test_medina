<?php

namespace Database\Seeders;

use App\Models\Counter;
use Illuminate\Database\Seeder;

class CounterSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [ 'name' => 'Loket 1', 'code' => 'L1', 'description' => 'Loket pelayanan umum 1', 'is_active' => true ],
            [ 'name' => 'Loket 2', 'code' => 'L2', 'description' => 'Loket pelayanan umum 2', 'is_active' => true ],
            [ 'name' => 'Loket 3', 'code' => 'L3', 'description' => 'Loket pelayanan umum 3', 'is_active' => true ],
        ];

        foreach ($data as $item) {
            Counter::updateOrCreate([ 'code' => $item[ 'code' ] ], $item);
        }
    }
}
