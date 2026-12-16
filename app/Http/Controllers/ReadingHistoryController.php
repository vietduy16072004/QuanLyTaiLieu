<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReadingHistoryController extends Controller
{
    public static function record($user, $id)
    {
        if (!$user || !$user->remember_reading) {
            return;
        }
        DB::transaction(function () use ($user, $id) {
            $owner = $user->getKey();
            if (!DB::table('nguoi_dung')->where('ma_nguoi_dung', $owner)->lockForUpdate()->value('remember_reading')) {
                return;
            }
            $history = DB::table('reading_history')->where('owner', $owner);
            (clone $history)->where('document', $id)->delete();
            DB::table('reading_history')->insert(['owner' => $owner, 'document' => $id]);
            $keep = (clone $history)->orderByDesc('id')->limit(30)->pluck('id');
            $history->whereNotIn('id', $keep)->delete();
        });
    }

    public function index(Request $request)
    {
        $entries = TaiLieu::join('reading_history', 'document', '=', 'ma_tai_lieu')
            ->where('owner', $request->user()->getKey())->orderByDesc('reading_history.id')->get();
        return view('history', compact('entries'));
    }

    public function update(Request $request)
    {
        $request->validate(['action' => 'required|in:on,off,clear']);
        if ($request->input('action') !== 'clear') {
            $user = $request->user();
            $user->remember_reading = $request->input('action') === 'on';
            $user->save();
        }
        if ($request->input('action') !== 'on') {
            DB::table('reading_history')->where('owner', $request->user()->getKey())->delete();
        }
        return back();
    }
}
