<div id="file-check" class="w-100 mt-2">
    <div role="status" class="small text-muted"></div>
    <img hidden class="img-fluid" style="max-height:220px" alt="Ảnh xem trước">
    <iframe hidden class="w-100 border-0" height="260" title="Xem trước PDF"></iframe>
</div>
<script>
(() => {
    const input = document.querySelector('input[name="file_upload"]');
    const panel = document.getElementById('file-check');
    const status = panel.querySelector('[role="status"]');
    let url;
    function clearPreview() {
        panel.querySelectorAll('img, iframe').forEach(item => {
            item.hidden = true;
            item.removeAttribute('src');
        });
        if (url) URL.revokeObjectURL(url);
        url = null;
        input.setCustomValidity('');
        status.textContent = '';
    }
    input.addEventListener('change', () => {
        clearPreview();
        const file = input.files[0];
        if (!file) return;
        status.textContent = file.name + ' · ' + (file.size / 1048576).toFixed(2) + ' MiB';
        if (file.size > 10 * 1048576) {
            input.setCustomValidity('Dung lượng tối đa là 10 MiB.');
            status.textContent += ' · ' + input.validationMessage;
            return;
        }
        const tag = file.type === 'application/pdf' ? 'iframe'
            : ['image/jpeg', 'image/png'].includes(file.type) ? 'img' : null;
        if (tag) {
            const preview = panel.querySelector(tag);
            url = URL.createObjectURL(file);
            preview.src = url;
            preview.hidden = false;
        }
    });
    input.form.addEventListener('reset', clearPreview);
})();
</script>
