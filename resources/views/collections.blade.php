@extends('layout')
@section('content')
<h3>Bộ sưu tập</h3>
<div class="mb-3">
    <a class="btn btn-outline-primary" href="{{ route('study.export', ['mode' => 'without-notes']) }}">Tải JSON không kèm ghi chú</a>
    <a class="btn btn-link" href="{{ route('study.export') }}">Tải JSON đầy đủ (có ghi chú cá nhân)</a>
    <p class="text-muted small mt-1">Cả hai tệp đều chứa bộ sưu tập và trạng thái đọc của bạn. Hãy giữ tệp riêng tư.</p>
</div>
<form class="d-flex gap-2 mb-3" action="{{ route('collections.save') }}" method="POST">
    @csrf
    <input class="form-control" name="name" maxlength="80" required placeholder="Tên bộ sưu tập" aria-label="Tên bộ sưu tập">
    <button class="btn btn-primary text-nowrap">Tạo bộ sưu tập</button>
</form>
@foreach($sets as $set)
<section class="card p-3 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <form class="d-flex gap-2" method="POST" action="{{ route('collections.save', $set->id) }}">
            @csrf
            <input class="form-control" name="name" value="{{ $set->name }}" required maxlength="80" aria-label="Đổi tên">
            <button class="btn btn-secondary">Lưu</button>
        </form>
        <form method="POST" action="{{ route('collections.delete', $set->id) }}" onsubmit="return confirm('Xóa bộ sưu tập này?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">Xóa bộ sưu tập</button>
        </form>
    </div>
    <form method="POST" action="{{ route('collections.share', $set->id) }}" class="my-2">
        @csrf
        @if(isset($links[$set->id]))
            <input class="form-control mb-2" aria-label="Liên kết chia sẻ" readonly onclick="this.select()" value="{{ route('shared', $links[$set->id]) }}">
            <button name="revoke" value="1" class="btn btn-outline-danger">Thu hồi liên kết</button>
        @else
            <button class="btn btn-outline-primary">Chia sẻ cho bất kỳ ai có liên kết</button>
        @endif
    </form>
    @forelse($items->get($set->id, []) as $item)
        <form class="mt-2" method="POST" action="{{ route('collections.save', $set->id) }}">
            @csrf
            <input type="hidden" name="document" value="{{ $item->ma_tai_lieu }}">
            <a href="{{ route('tailieu.detail', $item->ma_tai_lieu) }}">{{ $item->tieu_de }}</a>
            <button class="btn btn-sm text-danger" name="remove" value="1">Bỏ khỏi bộ</button>
        </form>
    @empty
        <p class="mt-2">Mở trang chi tiết tài liệu để thêm vào bộ sưu tập.</p>
    @endforelse
</section>
@endforeach
@endsection
