
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('.auth-form');

    forms.forEach(function (form) {
        form.addEventListener('submit', function () {
            const button = form.querySelector('button[type="submit"]');

            if (button) {
                button.disabled = true;
                button.textContent = 'جاري التنفيذ...';
            }
        });
    });
});
