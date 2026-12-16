@extends('layout')
@section('content')
<h2>Tài liệu thiếu thông tin</h2>
<form>
    <select name="department" aria-label="Khoa">
        <option value="">Tất cả khoa</option>
        @foreach($departments as $department)
            <option value="{{ $department->ma_khoa }}" {{ request('department') === $department->ma_khoa ? 'selected' : '' }}>{{ $department->ten_khoa }}</option>
        @endforeach
    </select>
    <button>Lọc</button>
</form>
@if($errors->any()) <p role="alert">Chọn tài liệu và ít nhất một môn hoặc loại hợp lệ.</p> @endif
<form method="post" action="{{ route('quality.classify') }}">
@csrf
<select name="ma_mon" aria-label="Môn học">
    <option value="">Giữ nguyên môn</option>
    @foreach($subjects as $subject)
        <option value="{{ $subject->ma_mon }}">{{ $subject->ten_mon }}</option>
    @endforeach
</select>
<select name="ma_loai" aria-label="Loại">
    <option value="">Giữ nguyên loại</option>
    @foreach($types as $type)
        <option value="{{ $type->ma_loai }}">{{ $type->ten_loai }}</option>
    @endforeach
</select>
<button>Xem trước thay đổi</button>
<table class="table"><thead><tr><th>Tài liệu</th><th>Thông tin thiếu</th><th>Thao tác</th></tr></thead>
<tbody>
@forelse($items as $item)
<tr>
    <td><label><input type="checkbox" name="ids[]" value="{{ $item->getKey() }}"> {{ $item->tieu_de }}</label></td>
    <td>
        @foreach(['ma_mon'=>'Môn học','ma_loai'=>'Loại','mo_ta'=>'Mô tả'] as $key=>$label)
            @if(blank($item->$key)) <span class="badge bg-warning text-dark">{{ $label }}</span> @endif
        @endforeach
    </td>
    <td><a href="{{ route('tailieu.edit', $item->getKey()) }}">Sửa</a></td>
</tr>
@empty
<tr><td colspan="3">Không có tài liệu thiếu thông tin.</td></tr>
@endforelse
</tbody></table>
</form>
{{ $items->links() }}
@endsection
