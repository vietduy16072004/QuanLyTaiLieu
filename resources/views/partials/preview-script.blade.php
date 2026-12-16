    <script>
        const preview = document.getElementById('previewModal');
        const frame = document.getElementById('previewFrame');
        const image = document.getElementById('previewImage');
        const fallback = document.getElementById('previewError');
        const download = document.getElementById('previewDownload');

        function resetPreview() {
            image.onerror = null;
            image.removeAttribute('src');
            frame.removeAttribute('src');
            download.removeAttribute('href');
            image.style.display = frame.style.display = fallback.style.display = 'none';
        }

        preview.addEventListener('hidden.bs.modal', resetPreview);
        preview.addEventListener('show.bs.modal', event => {
            if (!event.relatedTarget) {
                event.preventDefault();
                return;
            }
            resetPreview();
            const { url, title, ext, download: downloadUrl } = event.relatedTarget.dataset;
            document.getElementById('previewTitle').textContent = title;
            download.href = downloadUrl;
            if (ext === 'pdf') {
                frame.src = url + '#view=Fit';
                frame.style.display = 'block';
            } else if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].includes(ext)) {
                image.alt = title;
                image.onerror = () => {
                    image.style.display = 'none';
                    fallback.style.display = 'block';
                };
                image.src = url;
                image.style.display = 'block';
            } else {
                fallback.style.display = 'block';
            }
        });
    </script>
