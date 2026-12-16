<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TypeMergeController extends Controller
{
    public function merge(Request $request)
    {
        abort_unless($request->user()->vai_tro === 'quan_tri', 403);
        $data = $request->validate(['source'=>'required|string|max:10', 'target'=>'required|string|max:10|different:source']);
        return DB::transaction(function () use ($data, $request) {
            $types = DB::table('loai_tai_lieu')->whereIn('ma_loai', array_values($data))
                ->orderBy('ma_loai')->lockForUpdate()->pluck('ma_loai')->all();
            abort_unless(count(array_intersect($types, array_values($data))) === 2, 422);
            $items = TaiLieu::withTrashed()->where('ma_loai', $data['source'])->orderBy('ma_tai_lieu')->lockForUpdate()->get();
            $drafts = DB::table('document_drafts')->orderBy('id')->lockForUpdate()->get()->filter(
                fn ($row) => (json_decode($row->metadata, true, 512, JSON_THROW_ON_ERROR)['ma_loai'] ?? null) === $data['source']
            );
            $signature = hash('sha256', serialize([$data, $items->modelKeys(), $drafts->pluck('id')->all()]));
            if (!$request->boolean('confirm')) {
                session(['merge_preview' => $signature]);
                return view('merge-types', ['data'=>$data, 'count'=>$items->count(), 'drafts'=>$drafts->count()]);
            }
            abort_unless(session()->pull('merge_preview') === $signature, 409);
            foreach ($items as $item) {
                $item->update(['ma_loai'=>$data['target']]);
            }
            foreach ($drafts as $draft) {
                $meta = json_decode($draft->metadata, true);
                $meta['ma_loai'] = $data['target'];
                DB::table('document_drafts')->where('id', $draft->id)->update(['metadata'=>json_encode($meta, JSON_THROW_ON_ERROR)]);
            }
            DB::table('loai_tai_lieu')->where('ma_loai', $data['source'])->delete();
            return redirect()->route('loaitailieu.index')->with('success', 'Đã gộp loại tài liệu');
        });
    }
}
