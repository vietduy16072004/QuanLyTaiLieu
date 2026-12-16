<?php

namespace Tests\Unit;

use App\Models\TaiLieu;
use Tests\TestCase;

class DocumentNameTest extends TestCase
{
    public function test_download_names_preserve_unicode_and_the_stored_extension()
    {
        $document = new TaiLieu(['duong_dan_file' => '/uploads/course.pdf']);
        foreach ([
            'Đề thi 2025/2026.PDF' => 'Đề thi 2025-2026.pdf',
            'Học kỳ: 1' => 'Học kỳ- 1.pdf',
            'A\\B' => 'A-B.pdf',
            '...' => 'Tai-lieu.pdf',
            'NUL' => 'Tai-lieu.pdf',
        ] as $title => $expected) {
            $document->tieu_de = $title;
            $this->assertSame($expected, $document->downloadName());
        }
        $document->tieu_de = str_repeat('ệ', 150);
        $this->assertTrue(mb_check_encoding($document->downloadName(), 'UTF-8'));
        $this->assertLessThanOrEqual(204, strlen($document->downloadName()));
    }
}
