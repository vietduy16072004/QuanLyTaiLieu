<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubjectFeedControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_respects_follows()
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
        TaiLieu::whereKey('DOC')->update(['ma_mon'=>'M']);
        $this->post('/feed', ['subject'=>'M','follow'=>1]);
        $this->get('/feed')->assertOk()->assertSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/feed')->assertDontSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U1'))->post('/feed', ['subject'=>'M','follow'=>0]);
        $this->get('/feed')->assertDontSee('Sample');
    }
}
