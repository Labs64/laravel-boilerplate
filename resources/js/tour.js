// The guided tour of a page, by GuideChimp. The page provides the steps and the
// name of the tour with <x-tour>, and the button that starts it.
export function initTour() {
    const data = document.getElementById('guided-tour-steps');
    const button = document.querySelector('.guided-tour');

    if (!data || !button) {
        return;
    }

    const steps = JSON.parse(data.dataset.steps);

    // A dot marks a tour the user has not finished yet.
    if (!('completed' in data.dataset)) {
        button.dataset.new = '';
    }

    const remember = () => {
        delete button.dataset.new;

        fetch(data.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
        });
    };

    button.addEventListener('click', async () => {
        // The library is only fetched when somebody starts a tour.
        const [{ default: guideChimp }] = await Promise.all([
            import('guidechimp'),
            import('guidechimp/dist/guidechimp.min.css'),
        ]);

        // Steps that point at something missing on this page are left out.
        const tour = guideChimp(steps.filter((step) => !step.element || document.querySelector(step.element)));

        tour.on('onComplete', remember);
        tour.start();
    });
}
