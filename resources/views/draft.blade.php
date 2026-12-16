@extends('layout')
@section('content')
<h3>Bản nháp riêng tư</h3>
<p>Chỉ bạn xem được bản nháp. Khi xuất bản, tài liệu sẽ hiển thị công khai.</p>
@foreach($errors->all() as $error)
    <p role="alert">{{ $error }}</p>
@endforeach
<form method="POST" class="card p-3">
    @csrf
    <label>Mã tài liệu<input class="form-control mb-2" required maxlength="20" name="ma_tai_lieu" value="{{ old('ma_tai_lieu', $data['ma_tai_lieu']) }}"></label>
    <label>Tiêu đề<input class="form-control mb-2" required name="tieu_de" value="{{ old('tieu_de', $data['tieu_de']) }}"></label>
    <label>Mô tả<textarea class="form-control mb-2" name="mo_ta">{{ old('mo_ta', $data['mo_ta'] ?? '') }}</textarea></label>
    <button class="btn btn-primary">Xuất bản</button>
</form>
@endsection
