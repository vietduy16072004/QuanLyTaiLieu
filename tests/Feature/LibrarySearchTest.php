<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LibrarySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_and_favorite_search_stay_scoped_and_keep_queries_between_pages()
    {
        foreach (['GV01', 'GV02'] as $id) {
            DB::table('nguoi_dung')->insert([
                'ma_nguoi_dung' => $id, 'ho_ten' => $id, 'vai_tro' => 'giang_vien',
                'email' => $id . '@example.test', 'mat_khau' => 'unused',
            ]);
        }
        for ($i = 1; $i <= 22; $i++) {
            $code = sprintf('TL%02d', $i);
            $owner = $i === 22 ? 'GV02' : 'GV01';
            DB::table('tai_lieu')->insert([
                'ma_tai_lieu' => $code, 'ma_nguoi_dang' => $owner,
                'tieu_de' => 'Demo ' . $i, 'duong_dan_file' => $i % 2 ? 'demo.DOCX' : 'demo.doc',
                'ngay_tao' => '2026-01-01',
            ]);
            DB::table('yeu_thich')->insert([
                'ma_tai_lieu' => $code, 'ma_nguoi_dung' => $owner, 'ngay_them' => '2026-01-01',
            ]);
        }
        $this->actingAs(NguoiDung::findOrFail('GV01'));
        foreach (['tailieu.quanly', 'tailieu.ds_yeuthich'] as $route) {
            $url = route($route);
            $range = $this->get($url . '?from=2026-01-02&to=2026-01-01')->assertOk()->viewData('dsTaiLieu');
            $this->assertSame(21, $range->total());
            $this->assertStringContainsString('from=2026-01-02', $range->nextPageUrl());
            $this->assertSame(0, $this->get($url . '?to=2025-12-31')->viewData('dsTaiLieu')->total());
            $filtered = $this->get($url . '?format=Word&sort=title')->assertOk()->viewData('dsTaiLieu');
            $this->assertSame(21, $filtered->total());
            $this->assertSame('TL01', $filtered->first()->ma_tai_lieu);
            $this->assertStringContainsString('format=Word', $filtered->nextPageUrl());
            $this->assertStringContainsString('sort=title', $filtered->nextPageUrl());
            $this->get($url . '?format=PDF')->assertOk()->assertSee('Không tìm thấy tài liệu phù hợp.');
            $page = $this->get($url . '?tu_khoa=Demo')->assertOk()->assertSee('Trang sau')->viewData('dsTaiLieu');
            $this->assertSame(21, $page->total());
            $this->assertStringContainsString('tu_khoa=Demo', $page->nextPageUrl());
            $last = $this->get($page->nextPageUrl())->assertOk()->viewData('dsTaiLieu');
            $this->assertSame(['TL01'], $last->pluck('ma_tai_lieu')->all());
            $this->get($url . '?tu_khoa=TL22')->assertOk()->assertSee('Không tìm thấy tài liệu phù hợp.');
            $this->get($url . '?tu_khoa=TL03')->assertOk()->assertSee('Demo 3');
            $this->get($url . '?tu_khoa=Demo&page=3')->assertRedirect($page->url(2));
        }
    }
}
