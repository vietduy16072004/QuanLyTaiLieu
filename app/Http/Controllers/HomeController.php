<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TaiLieu;
use App\Models\Khoa;
use App\Models\MonHoc;
use App\Models\LoaiTaiLieu; // <--- Import thêm Loại
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // 1. Lấy danh sách cho bộ lọc
        $dsKhoa = Khoa::all();
        $dsMonHoc = MonHoc::all();
        $dsLoai = LoaiTaiLieu::all(); // <--- Lấy danh sách loại

        // 2. Query Tài liệu
        $query = TaiLieu::with(['nguoiDang', 'loaiTaiLieu', 'khoa', 'monHoc']);

        // --- CÁC BỘ LỌC ---
        if ($request->filled('tu_khoa')) {
            $request->validate(['tu_khoa' => 'string|max:255']);
            $term = $request->input('tu_khoa');
            $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $query->where(function ($match) use ($term, $pattern) {
                $match->where('ma_tai_lieu', $term)
                    ->orWhereRaw("tieu_de LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("mo_ta LIKE ? ESCAPE '!'", [$pattern]);
            });
        }
        if ($request->filled('tag')) {
            $request->validate(['tag' => 'string|max:60']);
            $query->whereIn('ma_tai_lieu', DB::table('document_tags')->select('document')->where('tag', $request->input('tag')));
        }
        if ($request->filled('ma_loai')) { // Lọc theo Loại
            $query->where('ma_loai', $request->ma_loai);
        }
        if ($request->filled('ma_khoa')) {
            $query->where('ma_khoa', $request->ma_khoa);
        }
        if ($request->filled('ma_mon')) {
            $query->where('ma_mon', $request->ma_mon);
        }

        $query->browse($request->only('format', 'sort', 'from', 'to'));
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'wb');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['Code', 'Title', 'Published', 'Format'], ',', '"', '');
                $safe = static fn ($value) => preg_match('/^\s*[=+@-]|^[\t\r\n]/u', $value) ? "'" . $value : $value;
                $query->without(['nguoiDang','khoa','monHoc','loaiTaiLieu'])->chunk(250, function ($rows) use ($out, $safe) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $safe($row->ma_tai_lieu), $safe($row->tieu_de), $row->ngay_tao,
                            $safe(pathinfo($row->duong_dan_file, PATHINFO_EXTENSION)),
                        ], ',', '"', '');
                    }
                });
                fclose($out);
            }, 'catalog.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
        }
        $dsTaiLieu = $query
            ->paginate(20)
            ->appends($request->only(['tu_khoa', 'ma_loai', 'ma_khoa', 'ma_mon', 'format', 'sort', 'from', 'to', 'tag']));

        // 3. Thống kê & Yêu thích
        $thongKe = null;
        $chartLabels = [];
        $chartValues = [];
        $daThich = [];

        if (Auth::check()) {
            $daThich = Auth::user()->taiLieuYeuThich->pluck('ma_tai_lieu')->toArray();

            if (Auth::user()->vai_tro !== 'sinh_vien') {
                $thongKe = [
                    'tong_tai_lieu' => TaiLieu::count(),
                    'tong_nguoi_dung' => \App\Models\NguoiDung::count(),
                    'tong_khoa' => Khoa::count(),
                ];

                $chartData = TaiLieu::query()
                    ->join('khoa', 'tai_lieu.ma_khoa', '=', 'khoa.ma_khoa')
                    ->select('khoa.ten_khoa', DB::raw('count(*) as total'))
                    ->groupBy('khoa.ten_khoa')
                    ->get();

                $chartLabels = $chartData->pluck('ten_khoa');
                $chartValues = $chartData->pluck('total');
            }
        }

        // Truyền thêm $dsLoai sang View
        $savedFilters = Auth::check()
            ? DB::table('saved_filters')->where('owner', Auth::id())->orderBy('name')->get() : [];
        return view('home', compact('savedFilters', 'dsTaiLieu', 'dsKhoa', 'dsMonHoc', 'dsLoai', 'daThich', 'thongKe', 'chartLabels', 'chartValues'));
    }

    public function show($id)
    {
        // Tìm tài liệu theo mã, nếu không thấy sẽ báo lỗi 404
        $taiLieu = TaiLieu::with(['nguoiDang', 'loaiTaiLieu', 'khoa', 'monHoc'])
                    ->where('ma_tai_lieu', $id)
                    ->firstOrFail();

        if (!request()->isMethod('head')) {
            ReadingHistoryController::record(Auth::user(), $id);
        }
        // Kiểm tra đã thích hay chưa (nếu đã đăng nhập)
        $daThich = false;
        if (Auth::check()) {
            $daThich = Auth::user()->taiLieuYeuThich->contains('ma_tai_lieu', $id);
        }

        // Trả về view chi tiết
        $related = collect();
        if ($taiLieu->ma_mon !== null || $taiLieu->ma_loai !== null) {
            $related = TaiLieu::where('ma_tai_lieu', '<>', $id)
                ->where(function ($query) use ($taiLieu) {
                    if ($taiLieu->ma_mon !== null) {
                        $query->where('ma_mon', $taiLieu->ma_mon);
                    }
                    if ($taiLieu->ma_loai !== null) {
                        $query->orWhere('ma_loai', $taiLieu->ma_loai);
                    }
                })
                ->orderByRaw('CASE WHEN ma_mon = ? THEN 0 ELSE 1 END', [$taiLieu->ma_mon])
                ->orderByDesc('ngay_tao')->orderByDesc('ma_tai_lieu')->limit(5)->get();
        }

        $tags = DB::table('document_tags')->where('document', $id)->orderBy('tag')->pluck('tag');
        return view('tailieu.detail', compact('tags', 'taiLieu', 'daThich', 'related'));
    }
}
