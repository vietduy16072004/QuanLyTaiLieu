<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_submissions_preserve_the_requested_state()
    {
        DB::table('nguoi_dung')->insert([
            'ma_nguoi_dung' => 'SV01', 'ho_ten' => 'Demo',
            'email' => 'demo@example.test', 'mat_khau' => 'unused',
        ]);
        DB::table('tai_lieu')->insert([
            'ma_tai_lieu' => 'TL01', 'ma_nguoi_dang' => 'SV01',
            "tieu_de" => "Duy's notes", 'duong_dan_file' => 'demo.pdf',
        ]);
        $link = route('tailieu.detail', 'TL01');
        $this->get($link . '?source=demo')->assertOk()
            ->assertSee('data-copy="' . $link . '"', false)
            ->assertSee("Duy's notes. " . $link)
            ->assertDontSee('source=demo');
        $url = route('tailieu.favorite', 'TL01');
        $this->post($url, ['favorite' => 1])->assertRedirect(route('login'));
        $this->actingAs(NguoiDung::findOrFail('SV01'));
        $this->get($url)->assertStatus(405);
        $this->post($url)->assertSessionHasErrors('favorite');
        $this->post(route('tailieu.favorite', 'missing'), ['favorite' => 1])->assertNotFound();
        $this->get('/')->assertOk()->assertSee('name="favorite" value="1"', false);
        foreach ([1, 1, 0, 0] as $desired) {
            $this->post($url, ['favorite' => $desired])->assertRedirect();
            $this->assertDatabaseCount('yeu_thich', $desired);
            if ($desired) {
                $this->actingAs(NguoiDung::findOrFail('SV01'));
                $this->get(route('tailieu.detail', 'TL01'))->assertOk()->assertSee('name="favorite" value="0"', false);
                $this->get(route('tailieu.ds_yeuthich'))->assertOk()
                    ->assertSee('name="favorite" value="0"', false)
                    ->assertSee('data-title="Duy&#039;s notes"', false)
                    ->assertSee('id="previewDownload"', false)
                    ->assertDontSee('onclick="showPreview', false);
            }
        }
    }
}
