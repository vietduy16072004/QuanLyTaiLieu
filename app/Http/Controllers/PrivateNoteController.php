<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrivateNoteController extends Controller
{
    public function index(Request $request)
    {
        $query = TaiLieu::join('notes', 'document', '=', 'ma_tai_lieu')
            ->where('owner', $request->user()->getKey());

        $entries = $query->orderBy('tieu_de')->orderBy('ma_tai_lieu')->paginate(20)->withQueryString();
        return view('notes', compact('entries'));
    }

    public function save(Request $request, $id)
    {
        $key = ['owner' => $request->user()->getKey(), 'document' => $id];
        if ($request->boolean('remove')) {
            DB::table('notes')->where($key)->delete();
        } else {
            TaiLieu::findOrFail($id);
            $data = $request->validate(['note' => 'required|string|max:4000']);
            DB::table('notes')->updateOrInsert($key, $data);
        }
        return back()->with('success', 'Đã cập nhật');
    }
}
