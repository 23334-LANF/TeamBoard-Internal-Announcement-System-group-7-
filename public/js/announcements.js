// Notice board helpers (Member 3).
// These checks are only for convenience; the server-side form requests and policy are the real protection.
document.addEventListener('DOMContentLoaded', () => {
    // 1. Live character counter and "title is required" message on the post/edit form
    const form = document.getElementById('announcement-form');
    if (form) {
        const title = form.querySelector('#title');
        const body = form.querySelector('#body');
        const counter = document.getElementById('body-count');
        const max = Number(body.getAttribute('maxlength')) || 5000;

        const updateCount = () => {
            counter.textContent = `${body.value.length} / ${max} characters`;
            counter.classList.toggle('near-limit', body.value.length > max * 0.9);
        };
        body.addEventListener('input', updateCount);
        updateCount();

        const setError = (input, message) => {
            document.getElementById(input.id + '-error').textContent = message;
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
        };

        form.addEventListener('submit', event => {
            let firstBad = null;
            if (title.value.trim() === '') {
                setError(title, 'The title is required.');
                firstBad = title;
            } else {
                setError(title, '');
            }
            if (body.value.trim() === '') {
                setError(body, 'The message is required.');
                firstBad = firstBad || body;
            } else {
                setError(body, '');
            }
            if (firstBad) {
                event.preventDefault();
                firstBad.focus();
            }
        });
    }

    // 2. Confirm before deleting
    document.querySelectorAll('.js-confirm-delete').forEach(f => {
        f.addEventListener('submit', event => {
            if (!confirm('Delete this announcement?')) event.preventDefault();
        });
    });

    // 3. Pin/unpin without reloading (admins). Sends the CSRF token from the layout's meta tag.
    document.querySelectorAll('.js-pin-form').forEach(f => {
        f.addEventListener('submit', async event => {
            event.preventDefault();
            const button = f.querySelector('button');
            button.disabled = true;
            try {
                const response = await fetch(f.action, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                if (!response.ok) throw new Error(response.status);
                const data = await response.json();
                button.textContent = data.pinned ? 'Unpin' : 'Pin to top';
                button.setAttribute('aria-pressed', data.pinned ? 'true' : 'false');
                document.getElementById('pin-badge').hidden = !data.pinned;
                document.getElementById('pin-status').textContent = data.message;
            } catch (e) {
                f.submit(); // fall back to a normal form submit
            } finally {
                button.disabled = false;
            }
        });
    });
});
