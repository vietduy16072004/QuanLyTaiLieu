@extends('layout')
@section('content')
<h3>Danh sách đọc</h3>
<form>@php $value = request('status'); @endphp<select class="form-select" name="status" aria-label="Lọc trạng thái" onchange="this.form.submit()"><option value="">Tất cả</option>@foreach(['unread'=>'Chưa đọc','reading'=>'Đang đọc','finished'=>'Đã đọc'] as $key => $label)
                <option value="{{ $key }}" {{ $value === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach</select></form>
@forelse($entries as $entry)
    <article class="card p-3 my-2">
        <a href="{{ route('tailieu.detail', $entry->ma_tai_lieu) }}">{{ $entry->tieu_de }}</a>
        <p class="text-break mb-0" style="white-space:pre-wrap">{{ ['unread'=>'Chưa đọc','reading'=>'Đang đọc','finished'=>'Đã đọc'][$entry->status] }}</p>
    </article>
@empty
    <p>Chưa có tài liệu.</p>
@endforelse
{{ $entries->links('pagination::bootstrap-4') }}
@endsection
