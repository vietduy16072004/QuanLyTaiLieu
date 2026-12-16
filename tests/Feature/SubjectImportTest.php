<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubjectImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_rejects_duplicates_and_import_requires_confirmation()
    {
        foreach (['U1','U2'] as $user) {
            DB::table('nguoi_dung')->insert([
                'ma_nguoi_dung' => $user, 'ho_ten' => $user, 'vai_tro' => 'quan_tri',
                'email' => "$user@example.test", 'mat_khau' => 'unused',
            ]);
        }
        DB::table('tai_lieu')->insert([
            'ma_tai_lieu' => 'DOC', 'tieu_de' => 'Sample', 'ma_nguoi_dang' => 'U1',
            'duong_dan_file' => 'sample.pdf',
        ]);
        $this->actingAs(NguoiDung::findOrFail('U1'));
        $path = '/mon-hoc/import';
        $file = fn ($text) => \Illuminate\Http\UploadedFile::fake()->createWithContent('subjects.csv', "ma_mon,ten_mon\n" . $text);
        $this->post($path, ['csv' => $file("a,Math\nA,Test")])->assertSee('trùng mã');
        $preview = $this->post($path, ['csv' => $file("B,Toán\nC,Anh")])->assertOk();
        $this->assertDatabaseCount('mon_hoc', 0);
        $this->post($path, ['confirm' => $preview->viewData('token')])->assertRedirect();
        $this->assertDatabaseCount('mon_hoc', 2);
        $this->post($path, ['confirm' => $preview->viewData('token')])->assertStatus(409);
    }
}
