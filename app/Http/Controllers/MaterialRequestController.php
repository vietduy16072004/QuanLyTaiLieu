<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaterialRequestController extends Controller
{
    public function index(Request $request)
    {
        $subjects = DB::table('mon_hoc')->orderBy('ten_mon')->get();
        $query = DB::table('material_requests')->join('mon_hoc', 'subject', '=', 'ma_mon');
        if ($request->user()->vai_tro === 'sinh_vien') {
            $query->where('owner', $request->user()->getKey());
        }
        $entries = $query->orderBy('closed')->orderByDesc('id')->paginate(20);
        return view('requests', compact('subjects', 'entries'));
    }

    public function save(Request $request, $id = null)
    {
        $user = $request->user();
        if (!$id) {
            $data = $request->validate([
                'subject' => 'required|string|exists:mon_hoc,ma_mon',
                'description' => 'required|string|max:500',
            ]);
            DB::table('material_requests')->insert($data + ['owner' => $user->getKey()]);
        } else {
            $entry = DB::table('material_requests')->find($id);
            abort_unless($entry && !$entry->closed, 404);
            if ($request->boolean('close')) {
                abort_unless($entry->owner === $user->getKey(), 403);
                $data = ['closed' => true];
            } else {
                abort_unless(in_array($user->vai_tro, ['giang_vien','quan_tri'], true), 403);
                $data = $request->validate(['answer' => 'required|string|max:20']);
                TaiLieu::where('ma_mon', $entry->subject)->findOrFail($data['answer']);
            }
            DB::table('material_requests')->where('id', $id)->where('closed', false)->update($data);
            if (isset($data['answer']) && $entry->answer !== $data['answer']) {
                DB::table('library_inbox')->insert([
                    'owner' => $entry->owner, 'message' => "Có phản hồi cho yêu cầu #$id", 'destination' => 'requests',
                ]);
            }
        }
        return redirect()->route('requests');
    }
}
