// Employee directory helpers (Member 2).
// These checks are only for convenience; the server-side form request is the real protection.
document.addEventListener('DOMContentLoaded', () => {
    // 1. Instant filter of the table rows on the current page
    const filter = document.getElementById('filter');
    if (filter) {
        const rows = document.querySelectorAll('#staff-table tbody tr');
        const empty = document.getElementById('filter-empty');
        filter.addEventListener('input', function () {
            const term = this.value.toLowerCase().trim();
            let visible = 0;
            rows.forEach(row => {
                const match = row.textContent.toLowerCase().includes(term);
                row.hidden = !match;
                if (match) visible++;
            });
            if (empty) empty.hidden = visible > 0;
        });
    }

    // 2. Client-side validation on the admin edit form
    const form = document.getElementById('employee-form');
    if (form) {
        const phonePattern = /^[0-9+\s()-]{7,20}$/;
        const setError = (input, message) => {
            const box = document.getElementById(input.id + '-error');
            if (box) box.textContent = message;
            if (message) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
        };

        form.addEventListener('submit', event => {
            const name = form.querySelector('#name');
            const phone = form.querySelector('#phone');
            let firstBad = null;

            if (name.value.trim() === '') {
                setError(name, 'The name is required.');
                firstBad = firstBad || name;
            } else {
                setError(name, '');
            }

            if (phone.value.trim() !== '' && !phonePattern.test(phone.value.trim())) {
                setError(phone, 'Use only digits, spaces, +, - and brackets (7 to 20 characters).');
                firstBad = firstBad || phone;
            } else {
                setError(phone, '');
            }

            if (firstBad) {
                event.preventDefault();
                firstBad.focus();
            }
        });
    }

    // 3. Confirm before deleting an employee
    document.querySelectorAll('.js-confirm-delete').forEach(form => {
        form.addEventListener('submit', event => {
            if (!confirm(`Delete ${form.dataset.name} from the directory? This cannot be undone.`)) {
                event.preventDefault();
            }
        });
    });
});
