<form method="GET" action="{{ url()->current() }}" class="d-flex flex-wrap gap-2 mb-3 align-items-center">
    <div class="input-group flex-grow-1" style="flex-basis: 18rem">
        <input type="search" name="tu_khoa" class="form-control" maxlength="255"
               aria-label="Tìm theo tiêu đề hoặc mã tài liệu" placeholder="Tiêu đề hoặc mã tài liệu"
               value="{{ request('tu_khoa') }}">
        <button type="submit" class="btn btn-primary">Tìm kiếm</button>
    </div>
    @include('partials.document-filters')
    @if(request()->filled('from') || request()->filled('to') || request()->filled('tu_khoa') || request()->filled('format') || request()->filled('sort'))
        <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Xóa bộ lọc</a>
    @endif
    <span class="text-muted small" role="status">{{ $dsTaiLieu->total() }} tài liệu</span>
</form>
