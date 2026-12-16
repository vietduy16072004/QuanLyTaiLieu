<details class="mb-3">
    <summary>Ghi chú riêng</summary>
    @php $value = DB::table('notes')->where('owner', auth()->id())->where('document', $taiLieu->ma_tai_lieu)->value('note'); @endphp
    <form method="POST" action="{{ route('notes.save', $taiLieu->ma_tai_lieu) }}">
        @csrf
        <textarea class="form-control my-2" name="note" maxlength="4000" required aria-label="Ghi chú riêng">{{ old('note', $value) }}</textarea>
        <button class="btn btn-primary btn-sm">Lưu</button>
        @if($value !== null)
            <button class="btn btn-outline-danger btn-sm" name="remove" value="1" formnovalidate>Xóa</button>
        @endif
    </form>
</details>
