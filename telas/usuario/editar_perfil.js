document.addEventListener('DOMContentLoaded', function () {
    const avatarUpload = document.getElementById('avatarUpload');
    const avatarPreview = document.getElementById('avatarPreview');

    if (avatarPreview) {
        avatarPreview.addEventListener('error', function () {
            const fallback = avatarPreview.getAttribute('data-fallback-src');
            if (fallback && avatarPreview.dataset.fallbackApplied !== '1') {
                avatarPreview.dataset.fallbackApplied = '1';
                avatarPreview.src = fallback;
            }
        });
    }

    if (avatarUpload && avatarPreview) {
        avatarUpload.addEventListener('change', function (event) {
            const [file] = event.target.files;
            if (file) {
                avatarPreview.src = URL.createObjectURL(file);
            }
        });
    }
});
