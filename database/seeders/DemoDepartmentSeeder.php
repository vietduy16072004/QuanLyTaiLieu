<?php

namespace Database\Seeders;

use App\Models\Khoa;
use Illuminate\Database\Seeder;

class DemoDepartmentSeeder extends Seeder
{
    public function run()
    {
        Khoa::firstOrCreate(['ma_khoa' => 'DEMO'], ['ten_khoa' => 'Khoa thực hành']);
    }
}
