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
        $this->folder = sys_get_temp_dir() . '/docs-' . bin2hex(random_bytes(10));
        $this->app->instance('path.public', $this->folder);
        $teacher = new NguoiDung();
        $teacher->forceFill([
            'ma_nguoi_dung' => 'GV01', 'ho_ten' => 'Demo', 'vai_tro' => 'giang_vien',
            'email' => 'demo@example.test', 'mat_khau' => 'unused',
        ])->save();
        // The production sessions table is provisioned outside the document migrations.
        \Illuminate\Support\Facades\Schema::create('sessions', function ($table) {
            $table->string('id')->primary();
            $table->boolean('is_kicked')->default(false);
        });
        $this->actingAs($teacher);
    }

    protected function tearDown(): void
    {
        if ($this->folder) {
            File::deleteDirectory($this->folder);
        }
        parent::tearDown();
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
        $this->assertFileExists($this->folder . $first);
        $this->delete(route('tailieu.destroy', 'C'))->assertRedirect(route('tailieu.quanly'));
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
        $this->assertCount(1, File::files($this->folder . '/uploads'));
    }
}
