// Document sharing helpers (Member 4).
// These checks are only for convenience; the server-side validation decides.
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('file');
    if (input) {
        const maxBytes = Number(input.dataset.maxBytes) || 10 * 1024 * 1024;
        const chosen = document.getElementById('file-chosen');
        const error = document.getElementById('file-error');
        const title = document.getElementById('title');

        const formatSize = bytes => bytes < 1024 * 1024
            ? `${(bytes / 1024).toFixed(1)} KB`
            : `${(bytes / 1024 / 1024).toFixed(1)} MB`;

        input.addEventListener('change', () => {
            const f = input.files[0];
            error.textContent = '';
            input.removeAttribute('aria-invalid');
            chosen.textContent = '';
            if (!f) return;

            if (f.size > maxBytes) {
                error.textContent = `"${f.name}" is ${formatSize(f.size)}. Files must be 10 MB or smaller.`;
                input.setAttribute('aria-invalid', 'true');
                input.value = '';
                return;
            }

            // Show the chosen file name and size before uploading
            chosen.textContent = `Selected: ${f.name} (${formatSize(f.size)})`;

            // Suggest a title from the file name if the title is empty
            if (title && title.value.trim() === '') {
                title.value = f.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
            }
        });
    }

    // Confirm before deleting
    document.querySelectorAll('.js-confirm-delete').forEach(form => {
        form.addEventListener('submit', event => {
            if (!confirm(`Delete "${form.dataset.title}"? The file will be removed for everyone.`)) {
                event.preventDefault();
            }
        });
    });
});
