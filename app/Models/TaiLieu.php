<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaiLieu extends Model
{
    protected $table = 'tai_lieu';
    protected $primaryKey = 'ma_tai_lieu';
    public $incrementing = false;
    protected $keyType = 'string';

    // --- THÊM 2 DÒNG NÀY ĐỂ KHỚP VỚI DATABASE CỦA BẠN ---
    const CREATED_AT = 'ngay_tao';
    const UPDATED_AT = 'ngay_cap_nhat';
    // ----------------------------------------------------

    protected $fillable = [
        'ma_tai_lieu', 'tieu_de', 'mo_ta', 'duong_dan_file', 
        'ma_nguoi_dang', 'ma_khoa', 'ma_loai', 'ma_mon'
    ];

    public function downloadName(): string
    {
        $extension = pathinfo($this->duong_dan_file, PATHINFO_EXTENSION);
        $title = preg_replace('~[\\\\/:*?"<>|\x00-\x1F\x7F]+~u', '-', $this->tieu_de);
        $title = trim($title, " .-");
        if ($extension !== '' && strcasecmp(pathinfo($title, PATHINFO_EXTENSION), $extension) === 0) {
            $title = pathinfo($title, PATHINFO_FILENAME);
        }
        $title = rtrim(mb_strcut($title, 0, 200, 'UTF-8'), " .-");
        if ($title === '' || preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(\.|$)/i', $title)) {
            $title = 'Tai-lieu';
        }

        return $title . ($extension === '' ? '' : '.' . $extension);
    }

    // Quan hệ: Tài liệu thuộc về 1 Người đăng
    public function nguoiDang() {
        return $this->belongsTo(NguoiDung::class, 'ma_nguoi_dang', 'ma_nguoi_dung');
    }

    // Quan hệ: Tài liệu thuộc về 1 Loại
    public function loaiTaiLieu() {
        return $this->belongsTo(LoaiTaiLieu::class, 'ma_loai', 'ma_loai');
    }

    // --- THÊM ĐOẠN NÀY VÀO ---
    // Quan hệ: Tài liệu thuộc về 1 Khoa
    public function khoa() {
        return $this->belongsTo(Khoa::class, 'ma_khoa', 'ma_khoa');
    }

    // Quan hệ: Tài liệu thuộc về Môn học
    public function monHoc() {
        return $this->belongsTo(MonHoc::class, 'ma_mon', 'ma_mon');
    }
}