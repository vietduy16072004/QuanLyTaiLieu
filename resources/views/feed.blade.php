@extends('layout')
@section('content')
<h3>Môn theo dõi</h3>
<details class="mb-3" @if($following->isEmpty()) open @endif>
    <summary>Chọn môn học ({{ $following->count() }})</summary>
    @forelse($subjects as $subject)
        @php $active = $following->containsStrict($subject->ma_mon); @endphp
        <form method="POST" class="my-2" action="{{ route('feed.change') }}">
            @csrf
            <input type="hidden" name="subject" value="{{ $subject->ma_mon }}">
            <button class="btn btn-outline-primary btn-sm" name="follow" value="{{ $active ? 0 : 1 }}">{{ $active ? 'Bỏ theo dõi' : 'Theo dõi' }}</button>
            {{ $subject->ten_mon }}
        </form>
    @empty
        <p>Chưa có môn học.</p>
    @endforelse
</details>
@forelse($feed as $item)
    <a class="card p-3 mb-2" href="{{ route('tailieu.detail', $item->ma_tai_lieu) }}">
        {{ $item->monHoc->ten_mon }} · {{ $item->tieu_de }}
    </a>
@empty
    <p>Chưa có tài liệu cho các môn bạn theo dõi.</p>
@endforelse
{{ $feed->links('pagination::bootstrap-4') }}
@endsection
