// The guided tour of a page, by GuideChimp. The page provides the steps, the
// optional beacons and the name of the tour with <x-tour>; the header has the
// button that starts it.

// The library is only fetched when a page needs it.
const loadGuideChimp = async (withBeacons) => {
    const [{ default: guideChimp }] = await Promise.all([
        import('guidechimp'),
        import('guidechimp/dist/guidechimp.min.css'),
    ]);

    if (withBeacons && !guideChimp.beacons) {
        const [{ default: beacons }] = await Promise.all([
            import('guidechimp/dist/plugins/beacons.min.js'),
            import('guidechimp/dist/plugins/beacons.min.css'),
        ]);
        guideChimp.extend(beacons);
    }

    return guideChimp;
};

// Steps that point at something missing on this page are left out.
const present = (steps) => steps.filter((step) => !step.element || document.querySelector(step.element));

export function initTour() {
    const data = document.getElementById('guided-tour-steps');
    const button = document.querySelector('.guided-tour');

    if (!data || !button) {
        return;
    }

    const steps = JSON.parse(data.dataset.steps);
    const beaconSteps = present(JSON.parse(data.dataset.beacons || '[]'));
    const completed = 'completed' in data.dataset;
    let beacons = null;

    // A dot marks a tour the user has not finished yet.
    if (!completed) {
        button.dataset.new = '';
    }

    const remember = () => {
        delete button.dataset.new;
        beacons?.removeAll();

        fetch(data.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
        });
    };

    button.addEventListener('click', async () => {
        const guideChimp = await loadGuideChimp(false);
        const tour = guideChimp(present(steps));

        tour.on('onComplete', remember);
        tour.start();
    });

    // Beacons: each opens a one-step tip about what needs the user here.
    if (!completed && beaconSteps.length) {
        loadGuideChimp(true).then((guideChimp) => {
            beacons = guideChimp.beacons(
                beaconSteps.map((step, index) => ({ id: `tip-${index}`, element: step.element, tour: [step] })),
                { position: 'top-right' },
            );
            beacons.showAll();
        });
    }
}
