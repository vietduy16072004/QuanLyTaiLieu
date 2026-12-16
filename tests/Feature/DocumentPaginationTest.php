<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_keeps_filters_and_orders_equal_dates_consistently()
    {
        DB::table('nguoi_dung')->insert([
            'ma_nguoi_dung' => 'SV01',
            'ho_ten' => 'Demo',
            'email' => 'demo@example.test',
            'mat_khau' => 'unused',
        ]);
        for ($n = 1; $n <= 21; $n++) {
            DB::table('tai_lieu')->insert([
                'ma_tai_lieu' => sprintf('TL%02d', $n),
                'ma_nguoi_dang' => 'SV01',
                'tieu_de' => "Demo $n",
                'ngay_tao' => '2026-01-01',
                'duong_dan_file' => 'demo.pdf',
            ]);
        }
        DB::table('tai_lieu')->where('ma_tai_lieu', 'TL02')->update([
            'ngay_tao' => '2025-03-01', 'duong_dan_file' => 'demo.PDF',
        ]);
        $range = $this->get('/?from=2025-03-01&to=2025-03-01')->assertOk()->viewData('dsTaiLieu');
        $this->assertSame(['TL02'], $range->pluck('ma_tai_lieu')->all());
        $this->get('/?from=2025-02-30')->assertSessionHasErrors('from');
        $oldest = $this->get('/?format=PDF&sort=oldest')->assertOk()->viewData('dsTaiLieu');
        $this->assertSame('TL02', $oldest->first()->ma_tai_lieu);
        $this->assertSame(21, $oldest->total());
        $this->get('/?format=Word')->assertOk()->assertSee('0 tài liệu');
        DB::table('tai_lieu')->where('ma_tai_lieu', 'TL02')->update(['ngay_tao' => '2026-01-01']);
        DB::table('tai_lieu')->where('ma_tai_lieu', 'TL04')->update(['mo_ta' => 'Progress 50%']);
        foreach (['TL04', 'Progress', '50%25'] as $term) {
            $result = $this->get('/?tu_khoa=' . $term)->assertOk()->viewData('dsTaiLieu');
            $this->assertSame(['TL04'], $result->pluck('ma_tai_lieu')->all());
        }
        $this->get('/?tu_khoa=Progress&format=Word')->assertOk()->assertSee('0 tài liệu');
        DB::table('loai_tai_lieu')->insert(['ma_loai' => 'A', 'ten_loai' => 'Type A']);
        DB::table('tai_lieu')->whereIn('ma_tai_lieu', ['TL02', 'TL03'])->update(['ma_loai' => 'A']);
        $related = $this->get(route('tailieu.detail', 'TL02'))->assertOk()->viewData('related');
        $this->assertSame(['TL03'], $related->pluck('ma_tai_lieu')->all());
        $this->get(route('tailieu.detail', 'TL01'))->assertDontSee('Tài liệu liên quan');
        $first = $this->get('/?tu_khoa=Demo')->assertOk()->assertSee('Trang sau');
        $page = $first->viewData('dsTaiLieu');
        $this->assertCount(20, $page);
        $this->assertStringContainsString('tu_khoa=Demo', $page->nextPageUrl());
        $second = $this->get($page->nextPageUrl())->assertOk()->assertSee('Trang trước');
        $this->assertSame(['TL01'], $second->viewData('dsTaiLieu')->pluck('ma_tai_lieu')->all());
        DB::table('tai_lieu')->where('ma_tai_lieu', 'TL01')->update(['tieu_de' => '=SUM(1)']);
        $csv = $this->get('/?export=csv&format=PDF')->assertOk()->streamedContent();
        $this->assertSame(22, substr_count($csv, "\n"));
        $this->assertStringContainsString("'=SUM(1)", $csv);
        $this->assertStringNotContainsString('demo@example.test', $csv);
        $this->assertStringNotContainsString('TL01', $this->get('/?export=csv&format=Word')->streamedContent());
        $this->get('/?tu_khoa=Missing')->assertOk()->assertDontSee('Trang sau');
    }
}
