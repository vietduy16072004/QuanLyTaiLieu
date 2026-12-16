<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaterialRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_scope_answer_and_close()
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
        $this->post('/requests', ['subject'=>'M','description'=>'Book request'])->assertRedirect();
        $id = DB::table('material_requests')->value('id');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/requests')->assertDontSee('Book request');
        $this->post("/requests/$id", ['answer'=>'DOC'])->assertForbidden();
        DB::table('nguoi_dung')->where('ma_nguoi_dung','U2')->update(['vai_tro'=>'giang_vien']);
        $this->actingAs(NguoiDung::findOrFail('U2'))->post("/requests/$id", ['answer'=>'DOC'])->assertRedirect();
        $this->actingAs(NguoiDung::findOrFail('U1'))->post("/requests/$id", ['close'=>1]);
        $this->assertDatabaseHas('material_requests', ['answer'=>'DOC', 'closed'=>1]);
    }
}
