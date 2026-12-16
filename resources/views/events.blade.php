@extends('layout')
@section('content')
<h2>Nhật ký tài liệu</h2>
<form><input name="document" placeholder="Mã tài liệu" value="{{ request('document') }}"><button>Lọc</button></form>
<table class="table"><thead><tr><th>Thời điểm</th><th>Mã tài liệu</th><th>Thao tác</th><th>Người thực hiện</th></tr></thead>
<tbody>
@foreach($events as $event)
<tr><td>{{ $event->occurred_at }}</td><td>{{ $event->document }}</td>
<td>{{ $event->action }}</td><td>{{ $event->actor ?? 'Hệ thống' }}</td></tr>
@endforeach
</tbody></table>
{{ $events->links() }}
@endsection
