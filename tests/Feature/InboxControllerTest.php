<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InboxControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_are_private()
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
        DB::table('mon_hoc')->insert(['ma_mon'=>'M','ten_mon'=>'Math']);
        $this->post('/feed', ['subject'=>'M','follow'=>1]);
        TaiLieu::create(['ma_mon'=>'M','ma_nguoi_dang'=>'U2','ma_tai_lieu'=>'NEW',
            'tieu_de'=>'Course upload','duong_dan_file'=>'a.pdf']);
        $id = DB::table('library_inbox')->value('id');
        $this->get('/inbox')->assertOk()->assertSee('Course upload');
        $this->actingAs(NguoiDung::findOrFail('U2'))->post("/inbox/$id");
        $this->assertDatabaseHas('library_inbox', ['seen'=>false]);
        $this->actingAs(NguoiDung::findOrFail('U1'))->post("/inbox/$id");
        $this->assertDatabaseHas('library_inbox', ['seen'=>true]);
    }
}
