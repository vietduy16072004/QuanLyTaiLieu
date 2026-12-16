<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavedFilterController extends Controller
{
    public function store(Request $request)
    {
        $name = $request->validate(['name' => 'required|string|max:80'])['name'];
        $filters = $request->validate([
            'tu_khoa' => 'nullable|string|max:255', 'format' => 'nullable|string|max:24',
            'sort' => 'nullable|string|max:12', 'ma_loai' => 'nullable|string|max:10',
            'ma_khoa' => 'nullable|string|max:10', 'ma_mon' => 'nullable|string|max:10',
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
        ]);
        DB::table('saved_filters')->updateOrInsert(
            ['owner' => $request->user()->getKey(), 'name' => $name],
            ['criteria' => json_encode($filters, JSON_THROW_ON_ERROR)]
        );
        return redirect()->route('home', $filters)->with('success', 'Đã lưu bộ lọc');
    }

    public function remove(Request $request, $id)
    {
        DB::table('saved_filters')->where('owner', $request->user()->getKey())->where('id', $id)->delete();
        return back();
    }
}
