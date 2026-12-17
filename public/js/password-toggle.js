// Show/hide for password fields: <button data-password-toggle="field-id">.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');

    if (!button) {
        return;
    }

    const input = document.getElementById(button.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', show ? 'true' : 'false');
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    button.querySelector('.password-toggle-text').textContent = show ? 'Hide' : 'Show';
});
