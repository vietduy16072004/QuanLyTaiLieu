<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MonHoc;
use Illuminate\Support\Facades\Auth;

class MonHocController extends Controller
{
    // Kiểm tra quyền Admin
    private function checkAdmin() {
        if (Auth::user()->vai_tro !== 'quan_tri') {
            abort(403, 'Bạn không có quyền truy cập!');
        }
    }

    // 1. Danh sách
    public function index()
    {
        $this->checkAdmin();
        $dsMonHoc = MonHoc::orderBy('ma_mon', 'asc')->get();
        return view('monhoc.index', compact('dsMonHoc'));
    }

    public function import(Request $request)
    {
        $this->checkAdmin();
        $key = 'subject_import.' . hash('sha256', Auth::id());
        if ($request->filled('confirm')) {
            $batch = $request->session()->pull($key);
            abort_unless($batch && $batch['token'] === $request->input('confirm'), 409);
            try {
                \DB::transaction(fn () => MonHoc::insert($batch['rows']));
            } catch (\Illuminate\Database\QueryException $e) {
                return redirect()->route('monhoc.index')->withErrors(['csv' => 'Không thể nhập. Hãy kiểm tra lại mã môn.']);
            }
            return redirect()->route('monhoc.index')->with('success', 'Đã nhập danh sách môn học');
        }
        $request->session()->forget($key);
        $request->validate(['csv' => 'required|file|max:512']);
        $input = fopen($request->file('csv')->getRealPath(), 'rb');
        $rows = [];
        $issues = [];
        $seen = [];
        $line = 0;
        while (($values = fgetcsv($input, 0, ',', '"', '')) !== false) {
            $line++;
            if ($line > 501) {
                $issues[] = 'Tối đa 500 môn.';
                break;
            }
            if ($line === 1) {
                $values[0] = ltrim($values[0] ?? '', "\xEF\xBB\xBF");
                if ($values !== ['ma_mon', 'ten_mon']) {
                    $issues[] = 'Dòng 1 cần có ma_mon,ten_mon.';
                }
                continue;
            }
            $code = strtoupper(trim($values[0] ?? ''));
            $name = trim($values[1] ?? '');
            if (count($values) !== 2 || !preg_match('/^[A-Z0-9_-]{1,10}$/D', $code)
                || !mb_check_encoding($name, 'UTF-8') || $name === '' || mb_strlen($name) > 100) {
                $issues[] = "Dòng $line không hợp lệ.";
                continue;
            }
            if (isset($seen[$code])) {
                $issues[] = "Dòng $line trùng mã $code.";
            }
            $seen[$code] = $line;
            $rows[] = ['ma_mon' => $code, 'ten_mon' => $name];
        }
        fclose($input);
        foreach (MonHoc::whereIn('ma_mon', array_keys($seen))->pluck('ma_mon') as $existing) {
            $issues[] = 'Mã đã tồn tại: ' . $existing;
        }
        if (!$rows) {
            $issues[] = 'Không có môn hợp lệ.';
        }
        $token = \Str::random(32);
        if (!$issues) {
            $request->session()->put($key, compact('token', 'rows'));
        }
        return view('monhoc.preview', compact('rows', 'issues', 'token'));
    }

    // 2. Form Thêm
    public function create()
    {
        $this->checkAdmin();
        return view('monhoc.create');
    }

    // 3. Xử lý Lưu
    public function store(Request $request)
    {
        $this->checkAdmin();
        $request->validate([
            'ma_mon' => 'required|unique:mon_hoc,ma_mon|max:10',
            'ten_mon' => 'required|max:100'
        ], [
            'ma_mon.unique' => 'Mã môn này đã tồn tại!',
        ]);

        $mon = new MonHoc();
        $mon->ma_mon = strtoupper($request->ma_mon);
        $mon->ten_mon = $request->ten_mon;
        $mon->save();

        return redirect()->route('monhoc.index')->with('success', 'Thêm môn học thành công!');
    }

    // 4. Form Sửa
    public function edit($id)
    {
        $this->checkAdmin();
        $monHoc = MonHoc::findOrFail($id);
        return view('monhoc.edit', compact('monHoc'));
    }

    // 5. Xử lý Cập nhật
    public function update(Request $request, $id)
    {
        $this->checkAdmin();
        $mon = MonHoc::findOrFail($id);
        
        $request->validate(['ten_mon' => 'required|max:100']);
        
        $mon->ten_mon = $request->ten_mon;
        $mon->save();

        return redirect()->route('monhoc.index')->with('success', 'Cập nhật thành công!');
    }

    // 6. Xóa
    public function destroy($id)
    {
        $this->checkAdmin();
        $mon = MonHoc::findOrFail($id);
        $mon->delete();
        return redirect()->route('monhoc.index')->with('success', 'Đã xóa môn học!');
    }
}
