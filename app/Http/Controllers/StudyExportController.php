<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudyExportController extends Controller
{
    public function download(Request $request)
    {
        $options = $request->validate(['mode' => 'sometimes|required|string|in:without-notes']);
        $omitNotes = isset($options['mode']);
        $filename = $omitNotes ? 'study-data-without-notes.json' : 'study-data.json';
        $owner = $request->user()->getKey();
        $collections = DB::table('collections')->where('owner', $owner)->orderBy('id')->get(['id','name']);
        $items = DB::table('collection_items')->join('collections','collections.id','=','collection_items.collection_id')
            ->where('collections.owner', $owner)->orderBy('document')->get(['collection_id','document'])->groupBy('collection_id');
        return response()->json([
            'version'=>1,
            'collections'=>$collections->map(fn ($set) => [
                'name'=>$set->name,
                'documents'=>$items->get($set->id, collect())->pluck('document'),
            ]),
            'reading'=>DB::table('reading')->where('owner', $owner)->orderBy('document')->get(['document','status']),
            'notes' => $omitNotes ? [] : DB::table('notes')->where('owner', $owner)->orderBy('document')->get(['document','note']),
        ], 200, [
            'Content-Disposition'=>'attachment; filename="' . $filename . '"',
            'Cache-Control'=>'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}
