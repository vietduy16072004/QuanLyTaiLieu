@extends('layout')
@section('content')
<h3>Xem trước danh sách môn</h3>
@foreach($issues as $issue)
    <p class="text-danger">{{ $issue }}</p>
@endforeach
<table class="table">
    <thead><tr><th>Mã</th><th>Môn học</th></tr></thead>
    @foreach($rows as $row)
        <tr><td>{{ $row['ma_mon'] }}</td><td>{{ $row['ten_mon'] }}</td></tr>
    @endforeach
</table>
<form method="POST">
    @csrf
    <a href="{{ route('monhoc.index') }}">Quay lại</a>
    @if(!$issues)
        <button class="btn btn-primary" name="confirm" value="{{ $token }}">Nhập {{ count($rows) }} môn</button>
    @endif
</form>
@endsection
