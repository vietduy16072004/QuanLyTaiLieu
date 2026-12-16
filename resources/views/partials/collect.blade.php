<details class="mb-3">
    <summary>Thêm vào bộ sưu tập</summary>
    @foreach(DB::table('collections')->where('owner', auth()->id())->get() as $set)
        <form class="d-inline" action="{{ route('collections.save', $set->id) }}" method="POST">
            @csrf
            <button class="btn btn-sm btn-outline-primary" name="document" value="{{ $taiLieu->ma_tai_lieu }}">{{ $set->name }}</button>
        </form>
    @endforeach
    <a href="{{ route('collections') }}">Quản lý bộ sưu tập</a>
</details>
