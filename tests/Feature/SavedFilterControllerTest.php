<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SavedFilterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_filters_belong_to_their_creator()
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
        $this->post('/filters', ['name' => 'Saved chemistry', 'format' => 'PDF', 'page' => 2])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Saved chemistry');
        $saved = DB::table('saved_filters')->first();
        $this->assertSame(['format' => 'PDF'], json_decode($saved->criteria, true));
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/')->assertDontSee('Saved chemistry');
        $this->delete('/filters/' . $saved->id);
        $this->assertDatabaseCount('saved_filters', 1);
    }
}
