<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    public function save(Request $request, $id)
    {
        $item = TaiLieu::findOrFail($id);
        $user = $request->user();
        abort_unless($user->vai_tro === 'quan_tri' ||
            ($user->vai_tro === 'giang_vien' && $user->getKey() === $item->ma_nguoi_dang), 403);
        $request->validate(['tags' => 'nullable|string|max:650']);
        $tags = collect(explode(',', $request->input('tags') ?? ''))
            ->map(fn ($value) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value))))
            ->filter(fn ($value) => $value !== '')->uniqueStrict()->values()->all();
        validator(['tags' => $tags], ['tags' => 'array|max:10', 'tags.*' => 'string|max:60'])->validate();
        DB::transaction(function () use ($tags, $id) {
            DB::table('document_tags')->where('document', $id)->delete();
            foreach ($tags as $tag) {
                DB::table('document_tags')->insert(['document' => $id, 'tag' => $tag]);
            }
        });
        return back();
    }
}
