<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['document' => 'nullable|string|max:20']);
        $query = DB::table('document_events');
        if ($request->user()->vai_tro !== 'quan_tri') {
            $query->where('owner', auth()->id());
        }
        if ($request->filled('document')) {
            $query->where('document', $request->document);
        }
        return view('events', ['events' => $query->latest('id')->paginate(30)->withQueryString()]);
    }
}
