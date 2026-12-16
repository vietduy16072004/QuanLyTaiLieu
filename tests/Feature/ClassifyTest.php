<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClassifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_scoped_classification()
    {
        foreach (['U1','U2'] as $user) {
            DB::table('nguoi_dung')->insert([
                'ma_nguoi_dung' => $user, 'ho_ten' => $user, 'vai_tro' => 'giang_vien',
                'email' => "$user@example.test", 'mat_khau' => 'unused',
            ]);
        }
        DB::table('tai_lieu')->insert([
            'ma_tai_lieu' => 'DOC', 'tieu_de' => 'Sample', 'ma_nguoi_dang' => 'U1',
            'duong_dan_file' => 'sample.pdf',
        ]);
        $this->actingAs(NguoiDung::findOrFail('U1'));
        DB::table('mon_hoc')->insert(['ma_mon'=>'M','ten_mon'=>'Math']);
        $data = ['ids'=>['DOC'],'ma_mon'=>'M'];
        $this->post('/metadata-quality', $data)->assertOk()->assertSee('Sample');
        $this->assertDatabaseHas('tai_lieu',['ma_mon'=>null]);
        $this->post('/metadata-quality', $data+['confirm'=>1])->assertRedirect();
        $this->assertDatabaseHas('tai_lieu',['ma_mon'=>'M']);
        $this->assertDatabaseHas('document_events',['document'=>'DOC','actor'=>'U1']);
        $this->actingAs(NguoiDung::find('U2'))->post('/metadata-quality', $data)->assertForbidden();
    }
}
