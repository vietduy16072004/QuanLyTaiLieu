<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QualityTest extends TestCase
{
    use RefreshDatabase;

    public function test_quality_filter()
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
        $this->get('/metadata-quality')->assertOk()->assertSee('Sample')->assertSee('Mô tả')->assertSee(route('tailieu.edit', 'DOC'));
        $this->get('/metadata-quality?department=OTHER')->assertOk()->assertDontSee('Sample');
        TaiLieu::find('DOC')->update(['mo_ta'=>'Filled']);
        $this->get('/metadata-quality')->assertDontSee('Mô tả');
        $this->actingAs(NguoiDung::find('U2'))->get('/metadata-quality')->assertOk()->assertDontSee('Sample');
    }
}
