@extends('layout')
@section('content')
<h3>Báo lỗi tài liệu</h3>
@forelse($reports as $row)
    <article class="card p-3 mb-3">
        <a href="{{ route('tailieu.detail', $row->document) }}">{{ $row->document }}</a>
        <p class="text-break">{{ $row->reason }}</p>
        <strong>{{ $row->resolution ?? 'Đang chờ xử lý' }}</strong>
        @if(!$row->resolution && auth()->user()->vai_tro === 'quan_tri')
            <form method="POST" action="{{ route('report.resolve', $row->id) }}">
                @csrf
                <input class="form-control my-2" required name="resolution" maxlength="500" aria-label="Kết quả xử lý">
                <button class="btn btn-primary">Hoàn tất xử lý</button>
            </form>
        @endif
    </article>
@empty
    <p>Chưa có báo lỗi.</p>
@endforelse
{{ $reports->links('pagination::bootstrap-4') }}
@endsection
