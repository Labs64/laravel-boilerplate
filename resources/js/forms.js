// Shared form behaviour: a reveal button for every password field, and a busy
// state for the forms marked data-busy, so a slow connection cannot send twice.

const html = document.documentElement;
const showLabel = html.dataset.passwordShow ?? 'Show';
const hideLabel = html.dataset.passwordHide ?? 'Hide';

for (const input of document.querySelectorAll('input[type="password"]')) {
    const wrapper = document.createElement('span');
    wrapper.className = 'password-field';

    input.parentNode.insertBefore(wrapper, input);
    wrapper.append(input);

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-reveal';
    button.setAttribute('aria-pressed', 'false');
    button.setAttribute('aria-label', showLabel);
    button.title = showLabel;
    button.textContent = showLabel;

    button.addEventListener('click', () => {
        const revealed = input.type === 'text';

        input.type = revealed ? 'password' : 'text';
        button.setAttribute('aria-pressed', String(! revealed));
        button.setAttribute('aria-label', revealed ? showLabel : hideLabel);
        button.title = revealed ? showLabel : hideLabel;
        button.textContent = revealed ? showLabel : hideLabel;
    });

    wrapper.append(button);
}

for (const form of document.querySelectorAll('form[data-busy]')) {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');

        if (button) {
            button.disabled = true;
            button.textContent = form.dataset.busy;
        }
    });
}

// A language is applied as soon as it is chosen.
for (const select of document.querySelectorAll('[data-locale-select]')) {
    select.addEventListener('change', () => select.form.requestSubmit());
}
