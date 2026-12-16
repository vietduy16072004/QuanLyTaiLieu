<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    private $folder;

    protected function setUp(): void
    {
        parent::setUp();
        \Storage::fake('local');
        $this->folder = sys_get_temp_dir() . '/docs-' . bin2hex(random_bytes(10));
        $this->app->instance('path.public', $this->folder);
        $teacher = new NguoiDung();
        $teacher->forceFill([
            'ma_nguoi_dung' => 'GV01', 'ho_ten' => 'Demo', 'vai_tro' => 'giang_vien',
            'email' => 'demo@example.test', 'mat_khau' => 'unused',
        ])->save();
        $this->actingAs($teacher);
    }

    protected function tearDown(): void
    {
        if ($this->folder) {
            File::deleteDirectory($this->folder);
        }
        parent::tearDown();
    }

    public function test_new_and_replacement_uploads_include_preflight_and_enforce_size()
    {
        $this->get(route('tailieu.create'))->assertOk()->assertSee('id="file-check"', false);
        $this->post(route('tailieu.store'), $this->payload('A'))->assertRedirect();
        $this->get(route('tailieu.edit', 'A'))->assertOk()->assertSee('id="file-check"', false);
        $this->post(route('tailieu.update', 'A'), [
            'tieu_de' => 'Example', 'file_upload' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf'),
        ])->assertSessionHasErrors('file_upload');
    }

    public function test_matching_bytes_warn_only_the_same_owner()
    {
        $this->post(route('tailieu.store'), $this->payload('D1'))->assertSessionMissing('duplicate_code');
        $this->post(route('tailieu.store'), $this->payload('D2'))->assertSessionHas('duplicate_code', 'D1');
        $this->get(route('tailieu.quanly'))->assertSee('trùng nội dung');
        \DB::table('nguoi_dung')->insert([
            'ma_nguoi_dung' => 'GV02', 'ho_ten' => 'Another', 'vai_tro' => 'giang_vien',
            'email' => 'another@example.test', 'mat_khau' => 'unused',
        ]);
        $this->actingAs(NguoiDung::findOrFail('GV02'))->post(route('tailieu.store'), $this->payload('D3'))
            ->assertSessionMissing('duplicate_code');
    }

    public function test_download_statistics_exclude_missing_files_and_head_requests()
    {
        $this->post(route('tailieu.store'), $this->payload('A'));
        $url = route('tailieu.download', 'A');
        $this->call('HEAD', $url);
        $this->get($url)->assertOk();
        File::delete($this->folder . TaiLieu::findOrFail('A')->duong_dan_file);
        $this->get($url)->assertRedirect();
        $this->assertDatabaseHas('daily_downloads', ['day' => now()->toDateString(), 'requests' => 1]);
    }

    public function test_inventory_counts_shared_paths_once_and_separates_unmeasured_files()
    {
        $this->post(route('tailieu.store'), $this->payload('A'));
        $copy = TaiLieu::findOrFail('A')->replicate();
        $copy->ma_tai_lieu = 'B';
        $copy->save();
        $inventory = new \App\Services\FileInventory();
        $this->assertSame(1, $inventory->summary()[0][2]);
        File::delete($this->folder . $copy->duong_dan_file);
        $this->assertSame(1, $inventory->summary()[0][4]);
        $this->artisan('library:usage')->assertExitCode(0);
    }

    public function test_file_audit_never_removes_unreferenced_uploads()
    {
        $this->post(route('tailieu.store'), $this->payload('A'));
        $this->artisan('library:audit')->assertExitCode(0);
        $file = $this->folder . '/uploads/unattached.pdf';
        file_put_contents($file, 'retain');
        File::delete($this->folder . TaiLieu::findOrFail('A')->duong_dan_file);
        $this->artisan('library:audit')->expectsOutput('Findings: 2')->assertExitCode(1);
        $this->assertSame('retain', file_get_contents($file));
        $this->assertDatabaseCount('tai_lieu', 1);
    }

    private function payload($id)
    {
        File::ensureDirectoryExists($this->folder);
        $path = tempnam($this->folder, 'source');
        file_put_contents($path, "%PDF-1.4\n%%EOF");
        return [
            'ma_tai_lieu' => $id, 'tieu_de' => 'Example',
            'file_upload' => new UploadedFile($path, 'demo.pdf', 'application/pdf', null, true),
        ];
    }

    public function test_uploads_with_same_name_are_independent_and_shared_files_survive_replacement()
    {
        foreach (['A', 'B'] as $id) {
            $this->post(route('tailieu.store'), $this->payload($id))->assertRedirect(route('tailieu.quanly'));
        }
        $first = TaiLieu::findOrFail('A')->duong_dan_file;
        $second = TaiLieu::findOrFail('B')->duong_dan_file;
        $this->assertNotSame($first, $second);
        $this->assertFileExists($this->folder . $second);
        $copy = TaiLieu::findOrFail('A')->replicate();
        $copy->ma_tai_lieu = 'C';
        $copy->save();
        $this->post(route('tailieu.update', 'A'), $this->payload('A'))->assertRedirect(route('tailieu.quanly'));
        $version = \DB::table('document_versions')->first();
        $this->assertSame("%PDF-1.4\n%%EOF", \Storage::disk('local')->get($version->path));
        $this->get(route('versions.download', $version->id))->assertOk();
        $this->assertFileExists($this->folder . $first);
        $this->delete(route('tailieu.destroy', 'C'))->assertRedirect();
        $this->get(route('tailieu.download', 'C'))->assertNotFound();
        $this->get(route('tailieu.quanly'))->assertOk()->assertSee('Khôi phục');
        $this->post(route('trash.restore', 'C'))->assertRedirect();
        $this->get(route('tailieu.download', 'C'))->assertOk();
        $this->assertFileDoesNotExist($this->folder . $first);
        $this->assertFileExists($this->folder . TaiLieu::findOrFail('A')->duong_dan_file);
    }

    public function test_cancelled_save_keeps_the_original_and_removes_the_new_upload()
    {
        $this->post(route('tailieu.store'), $this->payload('A'))->assertRedirect(route('tailieu.quanly'));
        $first = TaiLieu::findOrFail('A')->duong_dan_file;
        TaiLieu::updating(fn () => false);
        $this->post(route('tailieu.update', 'A'), $this->payload('A'))->assertStatus(500);
        $this->assertFileExists($this->folder . $first);
        $this->assertDatabaseCount('document_versions', 0);
        $this->assertEmpty(\Storage::disk('local')->allFiles('versions'));
        $this->assertCount(1, File::files($this->folder . '/uploads'));
    }
}
