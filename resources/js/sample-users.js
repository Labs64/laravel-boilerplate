// Sample accounts on the sign-in page (testing only, see SHOW_SAMPLE_USERS):
// a click fills in the form and copies the e-mail address.
document.querySelectorAll('[data-sample-email]').forEach((button) => {
    button.addEventListener('click', () => {
        const email = document.getElementById('email');
        const password = document.getElementById('password');

        email.value = button.dataset.sampleEmail;
        password.value = button.dataset.samplePassword;

        navigator.clipboard?.writeText(button.dataset.sampleEmail).then(() => {
            const note = document.createElement('span');
            note.textContent = button.dataset.copied;
            button.append(note);
            setTimeout(() => note.remove(), 1500);
        }, () => {});

        password.focus();
    });

    // From the sample accounts of the start page (?sample=address).
    if (new URLSearchParams(window.location.search).get('sample') === button.dataset.sampleEmail) {
        button.click();
    }
});
