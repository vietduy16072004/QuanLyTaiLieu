@extends('layout')
@section('content')
<h3>Yêu cầu tài liệu</h3>
<form class="card p-3 mb-3" method="POST">
    @csrf
    <select class="form-select" name="subject" aria-label="Môn học" required>
        @foreach($subjects as $subject)
            <option value="{{ $subject->ma_mon }}">{{ $subject->ten_mon }}</option>
        @endforeach
    </select>
    <textarea class="form-control my-2" name="description" required maxlength="500" placeholder="Mô tả tài liệu cần tìm"></textarea>
    <button class="btn btn-primary">Gửi yêu cầu</button>
</form>
@foreach($entries as $entry)
    <article class="card p-3 mb-2">
        <strong>{{ $entry->ten_mon }} · {{ $entry->closed ? 'Đã đóng' : ($entry->answer ? 'Đã phản hồi' : 'Đang chờ') }}</strong>
        <p class="text-break">{{ $entry->description }}</p>
        @if($entry->answer)
            <a href="{{ route('tailieu.detail', $entry->answer) }}">{{ $entry->answer }}</a>
        @endif
        @if(!$entry->closed)
            <form method="POST" class="d-flex gap-2" action="{{ route('requests.save', $entry->id) }}">
                @csrf
                @if(auth()->user()->vai_tro !== 'sinh_vien')
                    <input class="form-control" name="answer" placeholder="Mã tài liệu cùng môn" required>
                    <button class="btn btn-outline-primary">Liên kết</button>
                @endif
                @if(auth()->id() === $entry->owner)
                    <button class="btn btn-secondary" name="close" value="1" formnovalidate>Đóng</button>
                @endif
            </form>
        @endif
    </article>
@endforeach
{{ $entries->links('pagination::bootstrap-4') }}
@endsection
