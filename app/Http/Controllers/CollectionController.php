<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        $sets = DB::table('collections')->where('owner', $request->user()->getKey())->orderBy('name')->get();
        $items = TaiLieu::join('collection_items', 'document', '=', 'ma_tai_lieu')
            ->whereIn('collection_id', $sets->pluck('id'))->orderBy('tieu_de')->get()->groupBy('collection_id');
        return view('collections', compact('sets', 'items'));
    }

    public function save(Request $request, $id = null)
    {
        $owner = $request->user()->getKey();
        if ($id === null) {
            $name = $request->validate(['name' => 'required|string|max:80'])['name'];
            DB::table('collections')->insert(compact('owner', 'name'));
            return back();
        }
        $set = DB::table('collections')->where('owner', $owner)->where('id', $id);
        abort_unless($set->exists(), 404);
        if ($request->isMethod('delete')) {
            $set->delete();
        } elseif ($request->has('document')) {
            $code = $request->validate(['document' => 'required|string|max:20'])['document'];
            $key = ['collection_id' => $id, 'document' => $code];
            if ($request->boolean('remove')) {
                DB::table('collection_items')->where($key)->delete();
            } else {
                TaiLieu::findOrFail($code);
                DB::table('collection_items')->insertOrIgnore($key);
            }
        } else {
            $set->update($request->validate(['name' => 'required|string|max:80']));
        }
        return back()->with('success', 'Đã cập nhật bộ sưu tập');
    }
}
