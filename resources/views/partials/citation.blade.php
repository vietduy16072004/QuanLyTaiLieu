@php
    $link = route('tailieu.detail', $taiLieu->ma_tai_lieu);
    $citation = ($taiLieu->nguoiDang->ho_ten ?? 'Ẩn danh') . ' (' .
        \Carbon\Carbon::parse($taiLieu->ngay_tao)->format('Y-m-d') . '). ' . $taiLieu->tieu_de . '. ' . $link;
@endphp
<div class="mb-3" id="share-document">
    <button type="button" class="btn btn-outline-primary btn-sm" data-copy="{{ $link }}">Sao chép liên kết</button>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-copy="{{ $citation }}">Sao chép trích dẫn</button>
    <textarea class="form-control mt-2" readonly hidden aria-label="Nội dung sao chép"></textarea>
    <span class="small" role="status"></span>
</div>
<script>
    document.getElementById('share-document').addEventListener('click', async event => {
        const text = event.target.dataset.copy;
        if (!text) return;
        const area = event.currentTarget.querySelector('textarea');
        const status = event.currentTarget.querySelector('[role="status"]');
        area.hidden = true;
        try {
            await navigator.clipboard.writeText(text);
            status.textContent = 'Đã sao chép';
        } catch {
            area.hidden = false;
            area.value = text;
            area.select();
            status.textContent = 'Hãy sao chép phần văn bản đã chọn.';
        }
    });
</script>
