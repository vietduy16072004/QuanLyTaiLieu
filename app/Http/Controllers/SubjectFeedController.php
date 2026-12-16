<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubjectFeedController extends Controller
{
    public function index(Request $request)
    {
        $following = DB::table('subject_follows')->where('owner', $request->user()->getKey())->pluck('subject');
        $subjects = DB::table('mon_hoc')->orderBy('ten_mon')->get();
        $feed = TaiLieu::with('monHoc')->whereIn('ma_mon', $following)->orderByDesc('ngay_tao')
            ->orderByDesc('ma_tai_lieu')->paginate(20);
        return view('feed', compact('subjects','feed','following'));
    }

    public function change(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|exists:mon_hoc,ma_mon', 'follow'=>'required|boolean']);
        $row = ['owner' => $request->user()->getKey(), 'subject' => $data['subject']];
        if ($request->boolean('follow')) {
            DB::table('subject_follows')->insertOrIgnore($row);
        } else {
            DB::table('subject_follows')->where($row)->delete();
        }
        return redirect()->route('feed');
    }
}
