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
        $links = DB::table('collection_links')->whereIn('collection_id', $sets->pluck('id'))->pluck('token', 'collection_id');
        return view('collections', compact('sets', 'items', 'links'));
    }

    public function share(Request $request, $id)
    {
        abort_unless(DB::table('collections')->where('owner', $request->user()->getKey())->where('id', $id)->exists(), 404);
        if ($request->boolean('revoke')) {
            DB::table('collection_links')->where('collection_id', $id)->delete();
        } else {
            DB::table('collection_links')->updateOrInsert(['collection_id' => $id], ['token' => bin2hex(random_bytes(32))]);
        }
        return back();
    }

    public function shared($token)
    {
        $set = DB::table('collection_links')->join('collections', 'collection_id', '=', 'id')
            ->where('token', $token)->select('collections.id', 'collections.name')->first();
        abort_unless($set, 404);
        $items = TaiLieu::join('collection_items', 'document', '=', 'ma_tai_lieu')
            ->where('collection_id', $set->id)->with('monHoc')->orderBy('ma_mon')->orderBy('tieu_de')
            ->get(['ma_tai_lieu','tieu_de','ma_mon','ngay_tao']);
        return response()->view('shared', compact('set','items'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex');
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
