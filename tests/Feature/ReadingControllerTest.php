<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReadingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_entries()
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
        $this->post('/reading/DOC', ['status' => 'reading'])->assertRedirect();
        $this->get('/reading?status=reading')->assertOk()->assertSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/reading')->assertDontSee('Sample');
        $this->post('/reading/DOC', ['remove' => 1]);
        $this->assertDatabaseCount('reading', 1);
        $this->actingAs(NguoiDung::findOrFail('U1'))->post('/reading/DOC', ['remove' => 1]);
        $this->assertDatabaseCount('reading', 0);
    }
}
