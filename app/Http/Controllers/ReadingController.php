<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReadingController extends Controller
{
    public function index(Request $request)
    {
        $query = TaiLieu::join('reading', 'document', '=', 'ma_tai_lieu')
            ->where('owner', $request->user()->getKey());
        if ($request->filled('status')) {
            $query->where('reading.status', $request->validate(['status' => 'in:unread,reading,finished'])['status']);
        }
        $entries = $query->orderBy('tieu_de')->orderBy('ma_tai_lieu')->paginate(20)->withQueryString();
        return view('reading', compact('entries'));
    }

    public function save(Request $request, $id)
    {
        $key = ['owner' => $request->user()->getKey(), 'document' => $id];
        if ($request->boolean('remove')) {
            DB::table('reading')->where($key)->delete();
        } else {
            TaiLieu::findOrFail($id);
            $data = $request->validate(['status' => 'required|in:unread,reading,finished']);
            DB::table('reading')->updateOrInsert($key, $data);
        }
        return back()->with('success', 'Đã cập nhật');
    }
}
