<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrivateNoteControllerTest extends TestCase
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
        $this->post('/notes/DOC', ['note' => 'My note'])->assertRedirect();
        $this->get('/notes')->assertOk()->assertSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/notes')->assertDontSee('Sample');
        $this->post('/notes/DOC', ['remove' => 1]);
        $this->assertDatabaseCount('notes', 1);
        $this->actingAs(NguoiDung::findOrFail('U1'))->post('/notes/DOC', ['remove' => 1]);
        $this->assertDatabaseCount('notes', 0);
    }
}
