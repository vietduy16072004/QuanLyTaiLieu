<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\TaiLieu;
use App\Models\NguoiDung; 
use App\Models\MonHoc;
use App\Models\Khoa;
use App\Models\LoaiTaiLieu;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. Thống kê số lượng
        $totalTaiLieu   = TaiLieu::count();
        
        // Đếm từ bảng NguoiDung
        $totalNguoiDung = NguoiDung::count(); 
        
        $totalMonHoc    = MonHoc::count();
        $totalKhoa      = Khoa::count();

        // 2. Lấy 5 tài liệu mới nhất
        $recentDocs = TaiLieu::with(['nguoiDang', 'loaiTaiLieu'])
                             ->orderBy('ngay_tao', 'desc')
                             ->take(5)
                             ->get();

        // 3. Dữ liệu biểu đồ tròn (Theo loại)
        $statsByLoai = TaiLieu::select('ma_loai', DB::raw('count(*) as total'))
                              ->groupBy('ma_loai')
                              ->get();

        $chartLabels = [];
        $chartData   = [];

        foreach ($statsByLoai as $stat) {
            $loai = LoaiTaiLieu::find($stat->ma_loai);
            $chartLabels[] = $loai ? $loai->ten_loai : 'Khác'; 
            $chartData[]   = $stat->total;
        }

        // 4. Dữ liệu biểu đồ cột (Theo tháng trong năm nay)
        $month = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%m', ngay_tao) AS INTEGER)" : 'MONTH(ngay_tao)';
        $uploadsByMonth = TaiLieu::select(DB::raw($month . ' as month'), DB::raw('count(*) as total'))
                                 ->whereYear('ngay_tao', date('Y'))
                                 ->groupBy('month')
                                 ->pluck('total', 'month')
                                 ->toArray();

        $monthlyData = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyData[] = $uploadsByMonth[$i] ?? 0;
        }

        $period = $request->validate([
            'start' => 'nullable|date_format:Y-m-d',
            'end' => 'nullable|date_format:Y-m-d',
        ]);
        $start = now()->parse($period['start'] ?? now()->startOfMonth())->startOfDay();
        $end = now()->parse($period['end'] ?? now())->startOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        $until = $end->copy()->addDay();
        $prior = $start->copy()->subDays($start->diffInDays($until));
        $count = fn ($a, $b) => TaiLieu::where('ngay_tao', '>=', $a->toDateString())
            ->where('ngay_tao', '<', $b->toDateString())->count();
        $current = $count($start, $until);
        $previous = $count($prior, $start);

        $downloads = DB::table('daily_downloads')->whereBetween('day', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('day')->get();
        return view('dashboard.index', compact(
            'downloads',
            'start', 'end', 'prior', 'current', 'previous',
            'totalTaiLieu', 
            'totalNguoiDung', 
            'totalMonHoc', 
            'totalKhoa', 
            'recentDocs', 
            'chartLabels', 
            'chartData',
            'monthlyData'
        ));
    }
}
