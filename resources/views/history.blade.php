@extends('layout')
@section('content')
<h3>Lịch sử đọc</h3>
<p>Khi bật, hệ thống lưu tối đa 30 tài liệu gần nhất. Tắt sẽ xóa lịch sử đã lưu.</p>
<form method="POST" class="mb-3">
    @csrf
    @if(auth()->user()->remember_reading)
        <button class="btn btn-outline-danger" name="action" value="off">Tắt và xóa</button>
        <button class="btn btn-outline-secondary" name="action" value="clear">Xóa lịch sử</button>
    @else
        <button class="btn btn-primary" name="action" value="on">Bật lịch sử đọc</button>
    @endif
</form>
@foreach($entries as $entry)
    <a class="d-block mb-2" href="{{ route('tailieu.detail', $entry->ma_tai_lieu) }}">{{ $entry->tieu_de }}</a>
@endforeach
@endsection
