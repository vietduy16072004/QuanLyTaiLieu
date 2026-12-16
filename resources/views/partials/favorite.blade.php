<form method="POST" action="{{ route('tailieu.favorite', $document->ma_tai_lieu) }}"
      class="{{ $showLabel && strpos($buttonClass, 'w-100') !== false ? 'w-100' : 'd-inline' }}"
      @if($confirmRemoval) onsubmit="return confirm('Bỏ tài liệu này khỏi danh sách yêu thích?');" @endif>
    @csrf
    <input type="hidden" name="favorite" value="{{ $liked ? 0 : 1 }}">
    <button type="submit" class="{{ $buttonClass }}" title="{{ $liked ? 'Bỏ yêu thích' : 'Yêu thích' }}"
            aria-label="{{ $liked ? 'Bỏ yêu thích' : 'Yêu thích' }}">
        <i class="{{ $liked ? 'fas' : 'far' }} fa-heart" aria-hidden="true"></i>
        @if($showLabel) {{ $liked ? 'Đã thích' : 'Yêu thích' }} @endif
    </button>
</form>
