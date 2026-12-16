<details class="mb-3">
    <summary>Danh sách đọc</summary>
    @php $value = DB::table('reading')->where('owner', auth()->id())->where('document', $taiLieu->ma_tai_lieu)->value('status'); @endphp
    <form method="POST" action="{{ route('reading.save', $taiLieu->ma_tai_lieu) }}">
        @csrf
        <select class="form-select my-2" name="status" aria-label="Trạng thái đọc">@foreach(['unread'=>'Chưa đọc','reading'=>'Đang đọc','finished'=>'Đã đọc'] as $key => $label)
                <option value="{{ $key }}" {{ $value === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach</select>
        <button class="btn btn-primary btn-sm">Lưu</button>
        @if($value !== null)
            <button class="btn btn-outline-danger btn-sm" name="remove" value="1" formnovalidate>Xóa</button>
        @endif
    </form>
</details>
