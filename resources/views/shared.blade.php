<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $set->name }}</title>
    <style>body{max-width:52rem;margin:3rem auto;padding:1rem;font:1rem/1.6 system-ui;overflow-wrap:anywhere}
        @page { size: A4; margin: 18mm; }
        @media print {
            button { display:none; }
            body { margin:0; padding:0; font-size:11pt; }
            h2 { break-after:avoid; }
            li { break-inside:avoid; margin-bottom:1em; }
            a { text-decoration:none; color:black; }
            a::after { content:attr(href); display:block; font-size:9pt; }
        }
    </style>
</head>
<body>
    <h1>{{ $set->name }}</h1>
    <button onclick="window.print()">In danh sách A4</button>
    @forelse($items->groupBy('ma_mon') as $group)
        <h2>{{ $group->first()->monHoc->ten_mon ?? 'Chưa phân môn' }}</h2>
        <ol>
            @foreach($group as $item)
                <li>
                    <a href="{{ route('tailieu.detail', $item->ma_tai_lieu) }}">{{ $item->tieu_de }}</a>
                    <small>{{ $item->ngay_tao->format('d/m/Y') }}</small>
                </li>
            @endforeach
        </ol>
    @empty
        <p>Chưa có tài liệu.</p>
    @endforelse
</body>
</html>
