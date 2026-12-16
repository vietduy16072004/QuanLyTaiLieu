<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_excludes_the_administrator_and_preserves_role()
    {
        DB::table('khoa')->insert(['ma_khoa' => 'A', 'ten_khoa' => 'Test']);
        for ($i = 0; $i < 22; $i++) {
            DB::table('nguoi_dung')->insert([
                'ma_nguoi_dung' => "ID$i", 'ho_ten' => 'Demo', 'ma_khoa' => 'A',
                'email' => "$i@example.test", 'mat_khau' => 'unused',
                'vai_tro' => $i ? 'giang_vien' : 'quan_tri',
            ]);
        }
        $this->actingAs(NguoiDung::findOrFail('ID0'));
        $this->get('/nguoi-dung?q=ID0')->assertOk()->assertSee('0 người dùng');
        $page = $this->get('/nguoi-dung?q=Demo&department=A&role=giang_vien')
            ->assertOk()->viewData('dsNguoiDung');
        $this->assertSame(21, $page->total());
        $this->assertStringContainsString('role=giang_vien', $page->nextPageUrl());
        $this->actingAs(NguoiDung::findOrFail('ID1'))->get('/nguoi-dung')->assertForbidden();
    }
}
