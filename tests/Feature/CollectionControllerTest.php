<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CollectionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_manage_collections()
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
        $this->post('/collections', ['name' => 'Books'])->assertRedirect();
        $id = DB::table('collections')->value('id');
        $this->post("/collections/$id", ['document' => 'DOC']);
        $this->get('/collections')->assertOk()->assertSee('Sample');
        $this->post("/collections/$id/share");
        $link = route('shared', DB::table('collection_links')->value('token'));
        $this->actingAs(NguoiDung::findOrFail('U2'))->get($link)->assertOk()->assertSee('Sample')->assertSee('Chưa phân môn')->assertSee('In danh sách A4')->assertDontSee('U1');
        $this->post("/collections/$id/share", ['revoke'=>1])->assertNotFound();
        $this->actingAs(NguoiDung::findOrFail('U1'))->post("/collections/$id/share", ['revoke'=>1]);
        $this->get($link)->assertNotFound();
        $this->actingAs(NguoiDung::findOrFail('U2'))->delete("/collections/$id")->assertNotFound();
        $this->get('/collections')->assertDontSee('Books');
        $this->actingAs(NguoiDung::findOrFail('U1'))->delete("/collections/$id")->assertRedirect();
        $this->assertDatabaseCount('collection_items', 0);
        $this->assertDatabaseCount('tai_lieu', 1);
    }
}
