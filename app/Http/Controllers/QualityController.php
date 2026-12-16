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
            'types'=>DB::table('loai_tai_lieu')->orderBy('ten_loai')->get(),
            'subjects'=>DB::table('mon_hoc')->orderBy('ten_mon')->get(),
            'departments'=>DB::table('khoa')->orderBy('ten_khoa')->get(),
        ]);
    }

    public function classify(Request $request)
    {
        $query = $this->editable($request);
        $data = $request->validate([
            'ids'=>'required|array|min:1|max:25', 'ids.*'=>'required|string|distinct|max:20',
            'ma_mon'=>'nullable|required_without:ma_loai|string|exists:mon_hoc,ma_mon',
            'ma_loai'=>'nullable|required_without:ma_mon|string|exists:loai_tai_lieu,ma_loai',
        ]);
        $changes = array_filter(array_intersect_key($data, array_flip(['ma_mon','ma_loai'])), fn ($value) => $value !== null);
        return DB::transaction(function () use ($query, $data, $changes, $request) {
            $items = $query->whereIn('ma_tai_lieu', $data['ids'])->orderBy('ma_tai_lieu')->lockForUpdate()->get();
            abort_unless($items->count() === count($data['ids']), 403);
            $before = $items->map(fn ($item) => $item->only(['ma_tai_lieu','ma_mon','ma_loai']))->all();
            $hash = hash('sha256', serialize([auth()->id(), $before, $changes]));
            if (!$request->boolean('confirm')) {
                session(['classification_preview'=>$hash]);
                return view('classify', compact('items','changes'));
            }
            abort_unless(session()->pull('classification_preview') === $hash, 409);
            foreach ($items as $item) {
                $item->fill($changes);
                if ($item->isDirty()) {
                    $item->save();
                }
            }
            return redirect()->route('quality.index')->with('success', 'Đã cập nhật danh mục');
        });
    }
}
