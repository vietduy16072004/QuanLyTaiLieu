<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InboxController extends Controller
{
    public function index(Request $request)
    {
        $messages = DB::table('library_inbox')->where('owner', $request->user()->getKey())
            ->orderByDesc('id')->paginate(20);
        return view('inbox', compact('messages'));
    }

    public function mark(Request $request, $id)
    {
        DB::table('library_inbox')->where('owner', $request->user()->getKey())
            ->where('id', $id)->update(['seen' => true]);
        return back();
    }
}
