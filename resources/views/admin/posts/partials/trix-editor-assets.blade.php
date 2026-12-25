<!-- Trix Editor Assets -->
<link rel="stylesheet" type="text/css" href="https://unpkg.com/trix@2.0.8/dist/trix.css">
<script type="text/javascript" src="https://unpkg.com/trix@2.0.8/dist/trix.umd.min.js"></script>
<style>
    trix-toolbar .trix-button-row {
        flex-wrap: wrap;
        gap: 0.25rem;
    }
    trix-toolbar .trix-button-group {
        border-radius: 0.5rem;
        overflow: hidden;
        border-color: #e2e8f0;
        background-color: #f8fafc;
    }
    trix-editor {
        min-height: 380px !important;
        max-width: 100%;
        overflow-wrap: anywhere;
        border-color: #cbd5e1 !important;
        border-radius: 0.75rem !important;
        font-size: 0.95rem;
        line-height: 1.6;
        padding: 1rem !important;
    }
    trix-editor:focus {
        border-color: #2E7D32 !important;
        box-shadow: 0 0 0 1px #2E7D32 !important;
    }
    trix-editor figure.attachment img {
        max-width: 100%;
        height: auto;
        border-radius: 0.75rem;
    }
</style>

<script>
    (function () {
        if (window.__puskesmasTrixUploadBound) {
            return;
        }
        window.__puskesmasTrixUploadBound = true;

        const maxBytes = 5 * 1024 * 1024;
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        document.addEventListener('trix-file-accept', function (event) {
            const file = event.file;
            if (!file) {
                return;
            }

            if (!allowedTypes.includes(file.type)) {
                event.preventDefault();
                alert('Hanya file foto (JPG, PNG, WebP, atau GIF) yang dapat disisipkan ke dalam isi artikel.');
                return;
            }

            if (file.size > maxBytes) {
                event.preventDefault();
                alert('Ukuran foto sisipan maksimal 5 MB.');
            }
        });

        document.addEventListener('trix-attachment-add', function (event) {
            const attachment = event.attachment;
            if (!attachment || !attachment.file) {
                return;
            }

            const formData = new FormData();
            formData.append('file', attachment.file);

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
            const xhr = new XMLHttpRequest();

            xhr.open('POST', '{{ route('admin.posts.upload-attachment') }}', true);
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.addEventListener('progress', function (progressEvent) {
                if (progressEvent.lengthComputable) {
                    attachment.setUploadProgress((progressEvent.loaded / progressEvent.total) * 100);
                }
            });

            xhr.addEventListener('load', function () {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (data && data.url) {
                            attachment.setAttributes({
                                url: data.url,
                                href: data.href || data.url,
                            });
                            return;
                        }
                    } catch (e) {
                        // Jatuh ke penanganan error di bawah jika respons JSON tidak valid
                    }
                }

                attachment.remove();
                alert('Gagal mengunggah foto ke dalam artikel. Pastikan file berupa gambar maks. 5 MB.');
            });

            xhr.addEventListener('error', function () {
                attachment.remove();
                alert('Terjadi kesalahan jaringan saat mengunggah foto.');
            });

            xhr.send(formData);
        });
    })();
</script>
