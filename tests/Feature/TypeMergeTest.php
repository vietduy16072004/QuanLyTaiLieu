<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TypeMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_requires_preview_and_rolls_back()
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
        foreach (['A','B'] as $code) {
            DB::table('loai_tai_lieu')->insert(['ma_loai'=>$code, 'ten_loai'=>$code]);
        }
        DB::table('tai_lieu')->update(['ma_loai'=>'A']);
        $data = ['source'=>'A','target'=>'B'];
        $confirm = $data + ['confirm'=>1];
        $this->post('/merge-types', $confirm)->assertStatus(409);
        $this->post('/merge-types', $data)->assertOk()->assertSee('1 tài liệu');
        DB::statement("CREATE TRIGGER fail_delete BEFORE DELETE ON loai_tai_lieu BEGIN SELECT RAISE(ABORT, 'blocked'); END");
        $this->post('/merge-types', $confirm)->assertStatus(500);
        $this->assertDatabaseHas('tai_lieu', ['ma_loai'=>'A']);
        DB::statement('DROP TRIGGER fail_delete');
        $this->post('/merge-types', $data)->assertOk();
        $this->post('/merge-types', $confirm)->assertRedirect();
        $this->assertDatabaseHas('tai_lieu', ['ma_loai'=>'B']);
        $this->assertDatabaseMissing('loai_tai_lieu', ['ma_loai'=>'A']);
    }
}
