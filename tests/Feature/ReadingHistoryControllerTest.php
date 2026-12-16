<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReadingHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_opt_in_and_clear()
    {
        foreach (['U1','U2'] as $user) {
            DB::table('nguoi_dung')->insert([
                'ma_nguoi_dung' => $user, 'ho_ten' => $user, 'vai_tro' => 'sinh_vien',
                'email' => "$user@example.test", 'mat_khau' => 'unused',
            ]);
        }
        DB::table('tai_lieu')->insert([
            'ma_tai_lieu' => 'DOC', 'tieu_de' => 'Sample', 'ma_nguoi_dang' => 'U1',
            'duong_dan_file' => 'sample.pdf',
        ]);
        $this->actingAs(NguoiDung::findOrFail('U1'));
        $url = route('tailieu.detail', 'DOC');
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('reading_history', 0);
        $this->post('/history', ['action' => 'on']);
        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('reading_history', 1);
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/history')->assertDontSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U1'))->post('/history', ['action' => 'off']);
        $this->assertDatabaseCount('reading_history', 0);
    }
}
