<?php

namespace Tests\Feature;

use App\Models\Khoa;
use Database\Seeders\DemoDepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDepartmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_registration_has_a_department_without_overwriting_existing_names()
    {
        $this->seed(DemoDepartmentSeeder::class);
        $this->get('/register')->assertOk()->assertSee('Khoa thực hành');
        Khoa::whereKey('DEMO')->update(['ten_khoa' => 'Renamed']);
        $this->seed(DemoDepartmentSeeder::class);
        $this->assertDatabaseCount('khoa', 1);
        $this->assertDatabaseHas('khoa', ['ma_khoa' => 'DEMO', 'ten_khoa' => 'Renamed']);
        $this->assertDatabaseCount('nguoi_dung', 0);
    }
}
