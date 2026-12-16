<select name="format" aria-label="Định dạng tệp" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
    <option value="">Tất cả định dạng</option>
    @foreach(\App\Models\TaiLieu::FILE_GROUPS as $group => $extensions)
        <option value="{{ $group }}" {{ request('format') === $group ? 'selected' : '' }}>{{ $group }}</option>
    @endforeach
</select>
<select name="sort" aria-label="Sắp xếp tài liệu" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
    <option value="">Mới nhất</option>
    <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Cũ nhất</option>
    <option value="title" {{ request('sort') === 'title' ? 'selected' : '' }}>Tiêu đề A–Z</option>
</select>
