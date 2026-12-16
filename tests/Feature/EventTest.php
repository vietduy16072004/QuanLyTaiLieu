<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_scope()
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
        TaiLieu::findOrFail('DOC')->update(['tieu_de' => 'Confidential']);
        $this->assertDatabaseHas('document_events', ['actor'=>'U1','document'=>'DOC','action'=>'updated']);
        $this->get('/document-events?document=DOC')->assertOk()->assertSee('updated')->assertDontSee('Confidential');
        $this->get('/document-events?document=OTHER')->assertDontSee('updated');
        $this->actingAs(NguoiDung::findOrFail('U2'))->get('/document-events')->assertOk()->assertDontSee('updated');
    }
}
