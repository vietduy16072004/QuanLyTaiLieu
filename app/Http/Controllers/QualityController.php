<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QualityController extends Controller
{
    private function editable(Request $request)
    {
        $role = $request->user()->vai_tro;
        abort_unless(in_array($role, ['quan_tri','giang_vien'], true), 403);
        $query = TaiLieu::query();
        if ($role !== 'quan_tri') {
            $query->where('ma_nguoi_dang', auth()->id());
        }
        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->editable($request);
        $request->validate(['department'=>'nullable|string|max:20']);
        if ($request->filled('department')) {
            $query->where('ma_khoa', $request->department);
        }
        $query->where(function ($scope) {
            foreach (['ma_mon','ma_loai','mo_ta'] as $field) {
                $scope->orWhereNull($field)->orWhereRaw("TRIM($field) = ''");
            }
        });
        return view('quality', [
            'items'=>$query->orderBy('ma_tai_lieu')->paginate(25)->withQueryString(),
            'departments'=>DB::table('khoa')->orderBy('ten_khoa')->get(),
        ]);
    }
}
