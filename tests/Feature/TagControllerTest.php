<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_deduplicate_tags_and_scope_changes()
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
        $this->post('/topics/DOC', ['tags' => ' Math, math , ABC'])->assertRedirect();
        $this->assertDatabaseCount('document_tags', 2);
        $this->get('/?tag=math')->assertOk()->assertSee('Sample');
        $this->get('/?tag=biology')->assertDontSee('Sample');
        $this->actingAs(NguoiDung::findOrFail('U2'))->post('/topics/DOC', ['tags'=>''])->assertForbidden();
    }
}
