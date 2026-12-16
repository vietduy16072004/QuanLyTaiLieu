<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_scope_and_resolution()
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
        foreach ([1, 2] as $n) {
            $this->post('/report/DOC', ['reason' => 'Broken link'])->assertRedirect();
        }
        $this->assertDatabaseCount('document_reports', 1);
        $id = DB::table('document_reports')->value('id');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/reports')->assertDontSee('Broken link');
        $this->post("/reports/$id/resolve", ['resolution' => 'Fixed'])->assertForbidden();
        DB::table('nguoi_dung')->where('ma_nguoi_dung', 'U2')->update(['vai_tro' => 'quan_tri']);
        $this->actingAs(NguoiDung::findOrFail('U2'))->post("/reports/$id/resolve", ['resolution' => 'Fixed'])->assertRedirect();
        $this->actingAs(NguoiDung::findOrFail('U1'))->get('/reports')->assertSee('Fixed');
    }
}
