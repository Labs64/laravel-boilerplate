// Forms with data-confirm="question" ask before they are submitted. This also
// covers the delete buttons of the CRUD tables, which arrive after page load.
import { showModal } from 'gentelella/v4/modal';

// The button texts come from the form's data attributes, or else from "labels".
export function confirmForms(labels = {}) {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!form.dataset.confirm) {
            return;
        }

        event.preventDefault();

        const body = document.createElement('p');
        body.textContent = form.dataset.confirm;

        showModal({
            title: form.dataset.confirmTitle || labels.title,
            size: 'sm',
            body,
            actions: [
                { label: form.dataset.confirmCancel || labels.cancel, variant: 'ghost' },
                // form.submit() skips the submit event, so this does not ask twice.
                { label: form.dataset.confirmAction || labels.action, variant: 'danger', action: () => {
                    // Pages that warn before leaving know the answer was given.
                    document.dispatchEvent(new CustomEvent('confirm:accepted', { detail: form }));
                    form.submit();
                } },
            ],
        });
    });
}
