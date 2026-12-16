@if($dsTaiLieu->hasPages() || $dsTaiLieu->currentPage() > 1)
    <nav aria-label="Phân trang tài liệu" class="d-flex flex-wrap align-items-center justify-content-center gap-2 mt-3">
        @if(!$dsTaiLieu->onFirstPage())
            <a class="btn btn-sm btn-outline-primary" rel="prev" href="{{ $dsTaiLieu->previousPageUrl() }}">Trang trước</a>
        @endif
        @if($dsTaiLieu->currentPage() <= $dsTaiLieu->lastPage())
            <span class="text-muted small">Trang {{ $dsTaiLieu->currentPage() }} / {{ $dsTaiLieu->lastPage() }}</span>
        @else
            <a class="btn btn-sm btn-outline-primary" href="{{ $dsTaiLieu->url(1) }}">Về trang đầu</a>
        @endif
        @if($dsTaiLieu->hasMorePages())
            <a class="btn btn-sm btn-outline-primary" rel="next" href="{{ $dsTaiLieu->nextPageUrl() }}">Trang sau</a>
        @endif
    </nav>
@endif
