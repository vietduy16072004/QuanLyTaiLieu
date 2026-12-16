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
<table class="table"><thead><tr><th>Tài liệu</th><th>Thông tin thiếu</th><th>Thao tác</th></tr></thead>
<tbody>
@forelse($items as $item)
<tr>
    <td>{{ $item->tieu_de }}</td>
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
{{ $items->links() }}
@endsection
