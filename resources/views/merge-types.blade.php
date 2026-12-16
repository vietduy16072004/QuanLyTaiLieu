@extends('layout')
@section('content')
<h2>Gộp {{ $data['source'] }} vào {{ $data['target'] }}</h2>
<p>Chuyển {{ $count }} tài liệu (kể cả thùng rác) và {{ $drafts }} bản nháp, sau đó xóa loại nguồn.</p>
<form method="post" action="{{ route('types.merge') }}">
    @csrf
    @foreach($data as $key=>$value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <a href="{{ route('loaitailieu.index') }}">Hủy</a>
    <button name="confirm" value="1">Xác nhận gộp</button>
</form>
@endsection
