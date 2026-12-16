<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('document_reports');
        if ($request->user()->vai_tro !== 'quan_tri') {
            $query->where('owner', $request->user()->getKey());
        }
        $reports = $query->orderByRaw('CASE WHEN resolution IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('id')->paginate(20);
        return view('reports', compact('reports'));
    }

    public function report(Request $request, $id)
    {
        $reason = $request->validate(['reason' => 'required|string|max:500'])['reason'];
        TaiLieu::findOrFail($id);
        DB::table('document_reports')->insertOrIgnore([
            'owner' => $request->user()->getKey(), 'document' => $id, 'reason' => $reason,
        ]);
        return redirect()->route('reports');
    }

    public function resolve(Request $request, $id)
    {
        abort_unless($request->user()->vai_tro === 'quan_tri', 403);
        $data = $request->validate(['resolution' => 'required|string|max:500']);
        abort_unless(DB::table('document_reports')->whereNull('resolution')->where('id', $id)->update($data), 409);
        DB::table('library_inbox')->insert([
            'owner' => DB::table('document_reports')->where('id', $id)->value('owner'),
            'message' => "Đã xử lý báo lỗi #$id", 'destination' => 'reports',
        ]);
        return back();
    }
}
