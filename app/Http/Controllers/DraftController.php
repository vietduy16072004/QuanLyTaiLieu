<?php

namespace App\Http\Controllers;

use App\Models\TaiLieu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DraftController extends Controller
{
    private function draft(Request $request, $id)
    {
        abort_unless(in_array($request->user()->vai_tro, ['giang_vien','quan_tri'], true), 403);
        $draft = DB::table('document_drafts')->where('owner', $request->user()->getKey())->where('id', $id)->first();
        abort_unless($draft, 404);
        return $draft;
    }

    public function show(Request $request, $id)
    {
        $draft = $this->draft($request, $id);
        $data = json_decode($draft->metadata, true);
        return view('draft', compact('draft','data'));
    }

    public function publish(Request $request, $id)
    {
        $draft = $this->draft($request, $id);
        $data = json_decode($draft->metadata, true);
        $data = array_merge($data, $request->validate([
            'ma_tai_lieu' => 'required|string|max:20|unique:tai_lieu,ma_tai_lieu',
            'tieu_de' => 'required|string|max:255', 'mo_ta' => 'nullable|string|max:10000',
        ]));
        $disk = \Storage::disk('local');
        abort_unless($disk->exists($draft->path), 404);
        $file = '/uploads/' . \Illuminate\Support\Str::random(40) . '.' . pathinfo($draft->path, PATHINFO_EXTENSION);
        \File::ensureDirectoryExists(public_path('uploads'));
        try {
            if (!copy($disk->path($draft->path), public_path(ltrim($file, '/')))) {
                throw new \RuntimeException('Không thể xuất bản tệp.');
            }
            DB::transaction(function () use ($draft, $file, $data) {
                abort_unless(DB::table('document_drafts')->where('id', $draft->id)->delete(), 409);
                TaiLieu::create(array_merge($data, ['duong_dan_file' => $file, 'ma_nguoi_dang' => $draft->owner]));
            });
        } catch (\Throwable $error) {
            \File::delete(public_path(ltrim($file, '/')));
            throw $error;
        }
        $disk->delete($draft->path);
        return redirect()->route('tailieu.quanly');
    }
}
