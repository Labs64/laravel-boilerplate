// Sign in with a passkey, and add one on the account page. The library of
// Laravel Passkeys is fetched only on pages that use it, and only when the
// browser supports passkeys.
const showError = (container, message) => {
    const error = container.querySelector('[data-passkey-error]');

    if (error) {
        error.textContent = message;
        error.hidden = false;
    }
};

// Closing the browser's own prompt is not an error.
const isCancelled = (error) => error?.name === 'UserCancelledError' || error?.name === 'NotAllowedError';

async function start() {
    const login = document.querySelector('[data-passkey-login]');
    const register = document.querySelector('[data-passkey-register]');

    if (!login && !register) {
        return;
    }

    const { Passkeys } = await import('@laravel/passkeys');

    if (!Passkeys.isSupported()) {
        return;
    }

    if (login) {
        login.closest('.auth-passkey').hidden = false;

        login.addEventListener('click', async () => {
            try {
                const remember = () => document.querySelector('input[name="remember"]')?.checked ?? false;
                const response = await Passkeys.verify({ remember });

                window.location.assign(response.redirect || '/');
            } catch (error) {
                if (!isCancelled(error)) {
                    showError(login.closest('.auth-passkey'), login.dataset.error);
                }
            }
        });
    }

    if (register) {
        register.hidden = false;

        register.addEventListener('submit', async (event) => {
            event.preventDefault();

            try {
                // The server asks for the password again after a while.
                const status = await fetch(register.dataset.statusUrl, { headers: { Accept: 'application/json' } });

                if (!(await status.json()).confirmed) {
                    window.location.assign(register.dataset.confirmUrl);

                    return;
                }

                await Passkeys.register({ name: register.elements.name.value });
                window.location.reload();
            } catch (error) {
                if (!isCancelled(error)) {
                    showError(register, register.dataset.error);
                }
            }
        });
    }
}

// Once per page: a second set of handlers would ask for two passkeys on one
// submit, and the second request would replace the challenge of the first.
let started = null;

export function initPasskeys() {
    started ??= start();

    return started;
}

initPasskeys();
