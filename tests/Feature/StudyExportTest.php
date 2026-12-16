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

    public function test_account_isolation()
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
        foreach (['U1'=>'Mine','U2'=>'Private'] as $id=>$name) {
            $set = DB::table('collections')->insertGetId(['owner'=>$id, 'name'=>$name]);
            DB::table('collection_items')->insert(['collection_id'=>$set,'document'=>'DOC']);
            DB::table('notes')->insert(['owner'=>$id,'document'=>'DOC','note'=>$name]);
            DB::table('reading')->insert(['owner'=>$id,'document'=>'DOC','status'=>'reading']);
        }
        $this->get('/study-data.json?owner=U2')->assertOk()
            ->assertHeader('Content-Disposition','attachment; filename="study-data.json"')
            ->assertExactJson(['version'=>1, 'collections'=>[['name'=>'Mine','documents'=>['DOC']]],
                'notes'=>[['document'=>'DOC','note'=>'Mine']], 'reading'=>[['document'=>'DOC','status'=>'reading']]]);
    }
}
