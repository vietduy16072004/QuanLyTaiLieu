<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Models\TaiLieu;
use App\Models\LoaiTaiLieu;
use App\Models\Khoa;
use App\Models\MonHoc; // <--- QUAN TRỌNG: Phải có dòng này mới dùng được Môn học

class TaiLieuController extends Controller
{
    // 1. Hiển thị form Thêm mới
    public function create()
    {
        $dsLoai = LoaiTaiLieu::all();
        $dsKhoa = Khoa::all(); 
        $dsMonHoc = MonHoc::all(); // Lấy danh sách môn học
        return view('upload', compact('dsLoai', 'dsKhoa', 'dsMonHoc'));
    }

    // 2. Xử lý Lưu tài liệu mới
    public function store(Request $request)
    {
        $rules = [
            'ma_tai_lieu' => 'required|unique:tai_lieu,ma_tai_lieu',
            'tieu_de' => 'required',
            'file_upload' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,zip,rar,jpg,jpeg,png|max:10240',
        ];

        if (Auth::user()->vai_tro == 'quan_tri') {
            $rules['ma_khoa'] = 'required';
        }

        $request->validate($rules);

        $taiLieu = new TaiLieu();
        $taiLieu->ma_tai_lieu = $request->ma_tai_lieu;
        $taiLieu->tieu_de = $request->tieu_de;
        $taiLieu->mo_ta = $request->mo_ta;
        $taiLieu->ma_loai = $request->ma_loai;
        $taiLieu->ma_mon = $request->ma_mon; // Lưu môn học
        $taiLieu->ma_nguoi_dang = Auth::user()->ma_nguoi_dung;

        if (Auth::user()->vai_tro == 'quan_tri') {
            $taiLieu->ma_khoa = $request->ma_khoa;
        } else {
            $taiLieu->ma_khoa = Auth::user()->ma_khoa;
        }

        if ($request->boolean('draft')) {
            $disk = \Storage::disk('local');
            $path = $request->file('file_upload')->store('drafts', 'local');
            abort_unless($path, 500);
            try {
                $id = \DB::table('document_drafts')->insertGetId([
                    'owner' => Auth::id(), 'path' => $path,
                    'metadata' => json_encode($taiLieu->getAttributes(), JSON_THROW_ON_ERROR),
                ]);
            } catch (\Throwable $error) {
                $disk->delete($path);
                throw $error;
            }
            return redirect()->route('draft.show', $id);
        }
        $this->saveDocument($taiLieu, $request);

        return redirect()->route('tailieu.quanly')->with('success', 'Đã thêm tài liệu thành công!');
    }

    // 3. Hiển thị form Sửa tài liệu
    private function editable($id)
    {
        $item = TaiLieu::findOrFail($id);
        abort_unless(Auth::user()->vai_tro === 'quan_tri' || $item->ma_nguoi_dang === Auth::id(), 403);
        return $item;
    }

    public function version($id)
    {
        $version = \DB::table('document_versions')->find($id);
        abort_unless($version, 404);
        $item = $this->editable($version->document);
        $item->duong_dan_file = $version->path;
        $disk = \Storage::disk('local');
        abort_unless($disk->exists($version->path), 404);
        return $disk->download($version->path, $item->downloadName());
    }

    public function edit($id)
    {
        $taiLieu = $this->editable($id);
        $dsLoai = LoaiTaiLieu::all();
        $dsKhoa = Khoa::all();
        $dsMonHoc = MonHoc::all(); // <--- Dòng này cần import model MonHoc ở trên
        return view('edit', compact('taiLieu', 'dsLoai', 'dsKhoa', 'dsMonHoc'));
    }

    // 4. Xử lý Cập nhật tài liệu
    public function update(Request $request, $id)
    {
        $taiLieu = $this->editable($id);

        $request->validate([
            'tieu_de' => 'required',
            'file_upload' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,zip,rar,jpg,jpeg,png|max:10240',
        ]);

        $taiLieu->tieu_de = $request->tieu_de;
        $taiLieu->mo_ta = $request->mo_ta;
        $taiLieu->ma_loai = $request->ma_loai;
        $taiLieu->ma_mon = $request->ma_mon; // Cập nhật môn học

        if (Auth::user()->vai_tro == 'quan_tri') {
            $taiLieu->ma_khoa = $request->ma_khoa;
        }

        $this->saveDocument($taiLieu, $request);

        return redirect()->route('tailieu.quanly')->with('success', 'Cập nhật tài liệu thành công!');
    }

    private function saveDocument(TaiLieu $document, Request $request): void
    {
        $previous = $document->duong_dan_file;
        $file = $request->file('file_upload');
        if ($file) {
            $document->sha256 = hash_file('sha256', $file->getRealPath());
            $name = $file->hashName();
            $file->move(public_path('uploads'), $name);
            $document->duong_dan_file = '/uploads/' . $name;
        }

        $archive = null;
        try {
            \DB::transaction(function () use ($document, $previous, $file, &$archive) {
                if ($document->exists) {
                    $current = TaiLieu::lockForUpdate()->findOrFail($document->getKey());
                    abort_if($current->duong_dan_file !== $previous, 409);
                }
                if ($file && $previous) {
                    $source = public_path(ltrim($previous, '/'));
                    if (is_file($source)) {
                        $archive = 'versions/' . \Str::random(40) . '.' . pathinfo($source, PATHINFO_EXTENSION);
                        $stream = fopen($source, 'rb');
                        try {
                            abort_unless(\Storage::disk('local')->put($archive, $stream), 500);
                        } finally {
                            if (is_resource($stream)) {
                                fclose($stream);
                            }
                        }
                        \DB::table('document_versions')->insert(['document' => $document->getKey(), 'path' => $archive]);
                    }
                }
                if (!$document->save()) {
                    throw new \RuntimeException('Không thể lưu tài liệu.');
                }
            });
        } catch (\Throwable $error) {
            if ($archive) {
                \Storage::disk('local')->delete($archive);
            }
            if ($file) {
                File::delete(public_path('uploads/' . $name));
            }
            throw $error;
        }

        if ($file && $document->ma_nguoi_dang === Auth::id()) {
            $same = TaiLieu::where('ma_nguoi_dang', Auth::id())
                ->where('ma_tai_lieu', '<>', $document->getKey())
                ->where('sha256', $document->sha256)->value('ma_tai_lieu');
            if ($same !== null) {
                $request->session()->flash('duplicate_code', $same);
            }
        }
        if ($file && $previous) {
            $this->removeUnusedUpload($previous);
        }
    }

    private function removeUnusedUpload(string $path): void
    {
        $relative = ltrim($path, '/');
        if (dirname($relative) !== 'uploads' || strpos($relative, '\\') !== false) {
            return;
        }

        // Older documents may share the same timestamp-based filename.
        if (!TaiLieu::whereIn('duong_dan_file', [$relative, '/' . $relative])->exists()
            && is_file(public_path($relative))) {
            File::delete(public_path($relative));
        }
    }

    // 5. Xử lý Tải file
    public function download($ma_tai_lieu)
    {
        $taiLieu = TaiLieu::findOrFail($ma_tai_lieu);
        $path = ltrim($taiLieu->duong_dan_file, '/');
        $filePath = public_path($path);

        if (is_file($filePath) && is_readable($filePath)) {
            $download = response()->download($filePath, $taiLieu->downloadName());
            if (request()->isMethod('get') && !request()->hasHeader('Range')) {
                $day = now()->toDateString();
                \DB::table('daily_downloads')->insertOrIgnore(['day' => $day, 'requests' => 0]);
                \DB::table('daily_downloads')->where('day', $day)->increment('requests');
            }
            return $download;
        } else {
            return back()->with('download_error', 'Không thể tải tệp này. Vui lòng liên hệ người đăng.');
        }
    }

    // 6. Xử lý Xóa
    public function destroy($id)
    {
        $item = $this->editable($id);
        $disk = \Storage::disk('local');
        $archive = 'trash/' . \Str::random(40) . '.' . pathinfo($item->duong_dan_file, PATHINFO_EXTENSION);
        try {
            \DB::transaction(function () use ($item, $disk, $archive) {
                $current = TaiLieu::lockForUpdate()->findOrFail($item->getKey());
                abort_if($current->duong_dan_file !== $item->duong_dan_file, 409);
                $source = public_path(ltrim($item->duong_dan_file, '/'));
                if (is_file($source)) {
                    $stream = fopen($source, 'rb');
                    try {
                        abort_unless($disk->put($archive, $stream), 500);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                    $current->trash_path = $archive;
                    abort_unless($current->save(), 500);
                }
                abort_unless($current->delete(), 500);
            });
        } catch (\Throwable $error) {
            $disk->delete($archive);
            throw $error;
        }
        $this->removeUnusedUpload($item->duong_dan_file);
        return back()->with('success', 'Đã chuyển vào thùng rác');
    }

    public function restore($id)
    {
        $disk = \Storage::disk('local');
        $target = null;
        try {
            $source = \DB::transaction(function () use ($id, $disk, &$target) {
                $item = TaiLieu::onlyTrashed()->where('ma_nguoi_dang', Auth::id())->lockForUpdate()->findOrFail($id);
                $source = $item->trash_path;
                if ($source) {
                    abort_unless($disk->exists($source), 404);
                    File::ensureDirectoryExists(public_path('uploads'));
                    $item->duong_dan_file = '/uploads/' . \Str::random(40) . '.' . pathinfo($source, PATHINFO_EXTENSION);
                    $target = public_path(ltrim($item->duong_dan_file, '/'));
                    abort_unless(copy($disk->path($source), $target), 500);
                    $item->trash_path = null;
                }
                abort_unless($item->restore(), 500);
                return $source;
            });
        } catch (\Throwable $error) {
            if ($target) {
                File::delete($target);
            }
            throw $error;
        }
        if ($source) {
            $disk->delete($source);
        }
        return back()->with('success', 'Đã khôi phục tài liệu');
    }

    // 7. Xử lý Yêu thích
    public function updateFavorite(Request $request, $id)
    {
        $request->validate(['favorite' => 'required|boolean']);
        $document = TaiLieu::findOrFail($id);
        $favorites = $request->user()->taiLieuYeuThich();
        if ($request->boolean('favorite')) {
            $favorites->syncWithoutDetaching([$document->getKey()]);
        } else {
            $favorites->detach($document->getKey());
        }

        return redirect()->back()->with('success', 'Đã cập nhật danh sách yêu thích!');
    }

    public function danhSachYeuThich(Request $request)
    {
        $query = $request->user()->taiLieuYeuThich()
            ->with(['nguoiDang', 'loaiTaiLieu', 'khoa', 'monHoc']);

        return $this->libraryPage($request, $query, 'yeuthich', 'yeu_thich.ngay_them');
    }

    public function quanLyTaiLieu(Request $request)
    {
        $query = TaiLieu::where('ma_nguoi_dang', $request->user()->ma_nguoi_dung)
            ->with(['loaiTaiLieu', 'khoa', 'monHoc']);

        return $this->libraryPage($request, $query, 'tailieu.quanly');
    }

    private function libraryPage(Request $request, $query, string $view, string $dateColumn = 'tai_lieu.ngay_tao')
    {
        $request->validate(['tu_khoa' => 'nullable|string|max:255']);
        if ($request->filled('tu_khoa')) {
            $term = $request->input('tu_khoa');
            $query->where(function ($match) use ($term) {
                $match->where('tai_lieu.tieu_de', 'like', '%' . $term . '%')
                    ->orWhere('tai_lieu.ma_tai_lieu', $term);
            });
        }

        $dsTaiLieu = $query->browse($request->only('format', 'sort', 'from', 'to'), $dateColumn)
            ->paginate(20)->appends($request->only('tu_khoa', 'format', 'sort', 'from', 'to'));
        if ($dsTaiLieu->currentPage() > $dsTaiLieu->lastPage()) {
            return redirect($dsTaiLieu->url($dsTaiLieu->lastPage()));
        }

        return view($view, compact('dsTaiLieu'));
    }
}
