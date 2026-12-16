@extends('layout')
@section('content')
<h3>Ghi chú riêng</h3>

@forelse($entries as $entry)
    <article class="card p-3 my-2">
        <a href="{{ route('tailieu.detail', $entry->ma_tai_lieu) }}">{{ $entry->tieu_de }}</a>
        <p class="text-break mb-0" style="white-space:pre-wrap">{{ $entry->note }}</p>
    </article>
@empty
    <p>Chưa có tài liệu.</p>
@endforelse
{{ $entries->links('pagination::bootstrap-4') }}
@endsection
