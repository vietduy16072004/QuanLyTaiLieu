<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudyExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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
        foreach (['U1'=>'Mine','U2'=>'Private'] as $id=>$name) {
            $set = DB::table('collections')->insertGetId(['owner'=>$id, 'name'=>$name]);
            DB::table('collection_items')->insert(['collection_id'=>$set,'document'=>'DOC']);
            DB::table('notes')->insert(['owner'=>$id,'document'=>'DOC','note'=>$name]);
            DB::table('reading')->insert(['owner'=>$id,'document'=>'DOC','status'=>'reading']);
        }
    }

    public function test_account_isolation()
    {
        $this->get('/study-data.json?owner=U2')->assertOk()
            ->assertHeader('Content-Disposition','attachment; filename="study-data.json"')
            ->assertExactJson(['version'=>1, 'collections'=>[['name'=>'Mine','documents'=>['DOC']]],
                'notes'=>[['document'=>'DOC','note'=>'Mine']], 'reading'=>[['document'=>'DOC','status'=>'reading']]]);
    }

    public function test_export_without_notes_preserves_reading_data()
    {
        $this->get('/study-data.json?mode=without-notes')->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="study-data-without-notes.json"')
            ->assertExactJson([
                'version'=>1,
                'collections'=>[['name'=>'Mine', 'documents'=>['DOC']]],
                'reading'=>[['document'=>'DOC', 'status'=>'reading']],
                'notes'=>[],
            ]);
        $this->assertDatabaseHas('notes', ['owner'=>'U1', 'note'=>'Mine']);
    }

    public function test_unknown_mode_does_not_download_private_notes()
    {
        $this->getJson('/study-data.json?mode=typo')->assertStatus(422)->assertJsonValidationErrors('mode');
    }
}
