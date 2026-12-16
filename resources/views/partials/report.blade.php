<details class="mb-3">
    <summary>Báo lỗi tài liệu</summary>
    <form method="POST" action="{{ route('report', $taiLieu->ma_tai_lieu) }}">
        @csrf
        <textarea required maxlength="500" class="form-control" name="reason" aria-label="Mô tả lỗi"></textarea>
        <button class="btn btn-primary btn-sm">Gửi báo lỗi</button>
    </form>
</details>
