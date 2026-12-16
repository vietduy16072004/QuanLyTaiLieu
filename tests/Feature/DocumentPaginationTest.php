<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentPaginationTest extends TestCase
{
    public function test_search_keeps_filters_and_orders_equal_dates_consistently()
    {
        config(['app.key' => 'base64:' . base64_encode(random_bytes(32)), 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        foreach (['khoa', 'loai_tai_lieu', 'mon_hoc', 'nguoi_dung'] as $table) {
            DB::statement("CREATE TABLE $table (ma_khoa TEXT, ma_loai TEXT, ma_mon TEXT, ma_nguoi_dung TEXT)");
        }
        DB::statement('CREATE TABLE tai_lieu (ma_tai_lieu TEXT PRIMARY KEY, tieu_de TEXT, ngay_tao TEXT, duong_dan_file TEXT)');
        for ($n = 1; $n <= 21; $n++) {
            DB::table('tai_lieu')->insert([
                'ma_tai_lieu' => sprintf('TL%02d', $n),
                'tieu_de' => "Demo $n",
                'ngay_tao' => '2026-01-01',
                'duong_dan_file' => 'demo.pdf',
            ]);
        }
        $first = $this->get('/?tu_khoa=Demo')->assertOk()->assertSee('Trang sau');
        $page = $first->viewData('dsTaiLieu');
        $this->assertCount(20, $page);
        $this->assertStringContainsString('tu_khoa=Demo', $page->nextPageUrl());
        $second = $this->get($page->nextPageUrl())->assertOk()->assertSee('Trang trước');
        $this->assertSame(['TL01'], $second->viewData('dsTaiLieu')->pluck('ma_tai_lieu')->all());
        $this->get('/?tu_khoa=Missing')->assertOk()->assertDontSee('Trang sau');
    }
}
