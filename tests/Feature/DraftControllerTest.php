<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DraftControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_is_private_until_published()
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
        \Storage::fake('local');
        $dir = sys_get_temp_dir() . '/draft-' . bin2hex(random_bytes(10));
        $this->app->instance('path.public', $dir);
        try {
            $data = ['ma_tai_lieu' => 'P1','tieu_de' => 'DraftDoc'];
            $this->post(route('tailieu.store'), $data + [
                'draft' => 1, 'file_upload' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'),
            ])->assertRedirect();
            $draft = DB::table('document_drafts')->first();
            \Storage::disk('local')->assertExists($draft->path);
            $this->assertDirectoryDoesNotExist($dir);
            $this->get('/')->assertDontSee('DraftDoc');
            $url = '/drafts/' . $draft->id;
            $this->actingAs(NguoiDung::findOrFail('U2'))->get($url)->assertNotFound();
            $this->post($url, $data)->assertNotFound();
            $this->actingAs(NguoiDung::findOrFail('U1'))->get($url)->assertOk();
            $this->post($url, $data)->assertRedirect(route('tailieu.quanly'));
            $this->assertDatabaseHas('tai_lieu', ['ma_tai_lieu' => 'P1']);
            \Storage::disk('local')->assertMissing($draft->path);
        } finally {
            \File::deleteDirectory($dir);
        }
    }
}
