<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaiLieu extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;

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

    protected static function booted()
    {
        foreach (['created', 'updated', 'deleted', 'restored'] as $event) {
            static::$event(function ($item) use ($event) {
                if ($event === 'updated' && $item->wasChanged('deleted_at')) {
                    return;
                }
                \DB::table('document_events')->insert([
                    'document' => $item->getKey(), 'owner' => $item->ma_nguoi_dang,
                    'actor' => auth()->id(), 'action' => $event,
                ]);
            });
        }
        static::created(function ($item) {
            if (!$item->ma_mon) {
                return;
            }
            \DB::table('subject_follows')->where('subject', $item->ma_mon)->orderBy('owner')
                ->chunk(250, function ($followers) use ($item) {
                    \DB::table('library_inbox')->insert($followers->map(fn ($row) => [
                        'owner' => $row->owner, 'destination' => 'feed',
                        'message' => 'Tài liệu mới: ' . mb_substr($item->tieu_de, 0, 200),
                    ])->all());
                });
        });
    }

    public const FILE_GROUPS = [
        'PDF' => ['pdf'],
        'Word' => ['doc', 'docx'],
        'PowerPoint' => ['ppt', 'pptx'],
        'Ảnh' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
        'Nén' => ['zip', 'rar'],
    ];

    public function scopeBrowse($query, array $filters, string $dateColumn = 'tai_lieu.ngay_tao')
    {
        $dates = validator($filters, [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ])->validate();
        $start = $dates['from'] ?? null;
        $end = $dates['to'] ?? null;
        if ($start && $end && $start > $end) {
            [$start, $end] = [$end, $start];
        }
        if ($start) {
            $query->where($dateColumn, '>=', $start);
        }
        if ($end) {
            $query->where($dateColumn, '<', \Carbon\Carbon::parse($end)->addDay()->toDateString());
        }

        $group = $filters['format'] ?? null;
        if (is_string($group) && isset(self::FILE_GROUPS[$group])) {
            $query->where(function ($match) use ($group) {
                foreach (self::FILE_GROUPS[$group] as $extension) {
                    $match->orWhereRaw('LOWER(tai_lieu.duong_dan_file) LIKE ?', ['%.' . $extension]);
                }
            });
        }

        $order = $filters['sort'] ?? null;
        if ($order === 'title') {
            $query->orderBy('tai_lieu.tieu_de');
        } else {
            $query->orderBy($dateColumn, $order === 'oldest' ? 'asc' : 'desc');
        }

        return $query->orderByDesc('tai_lieu.ma_tai_lieu');
    }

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
