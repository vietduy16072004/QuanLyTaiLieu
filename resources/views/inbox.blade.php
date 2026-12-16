@extends('layout')
@section('content')
<h3>Thông báo</h3>
@forelse($messages as $message)
    <article class="card mb-2 p-3">
        <small>{{ $message->created_at }}</small>
        <a class="{{ $message->seen ? 'text-muted' : 'fw-bold' }}" href="{{ route($message->destination) }}">{{ $message->message }}</a>
        @if(!$message->seen)
            <form method="POST" action="{{ route('inbox.mark', $message->id) }}">
                @csrf
                <button class="btn btn-sm btn-outline-secondary">Đánh dấu đã đọc</button>
            </form>
        @endif
    </article>
@empty
    <p>Chưa có thông báo.</p>
@endforelse
{{ $messages->links('pagination::bootstrap-4') }}
@endsection
