@extends('layout')
@section('content')
<h2>Xác nhận phân loại</h2>
<form method="post" action="{{ route('quality.classify') }}">
    @csrf
    @foreach($changes as $key=>$value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    @foreach($items as $item)
        <input type="hidden" name="ids[]" value="{{ $item->getKey() }}">
        <p>{{ $item->tieu_de }} ({{ $item->getKey() }})
        @foreach($changes as $key=>$value)
            · {{ $key === 'ma_mon' ? 'Môn' : 'Loại' }} {{ $item->$key ?? '—' }} → {{ $value }}
        @endforeach
        </p>
    @endforeach
    <a href="{{ route('quality.index') }}">Hủy</a>
    <button name="confirm" value="1">Xác nhận</button>
</form>
@endsection
