<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $set->name }}</title>
    <style>body{max-width:52rem;margin:3rem auto;padding:1rem;font:1rem/1.6 system-ui;overflow-wrap:anywhere}</style>
</head>
<body>
    <h1>{{ $set->name }}</h1>
    @forelse($items as $item)
        <p><a href="{{ route('tailieu.detail', $item->ma_tai_lieu) }}">{{ $item->tieu_de }}</a></p>
    @empty
        <p>Chưa có tài liệu.</p>
    @endforelse
</body>
</html>
