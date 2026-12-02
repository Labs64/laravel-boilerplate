// Roles and permissions: the permission editor of a role, filters of long
// lists, and the comparison form. Texts come from data attributes of the page,
// so that they can be translated; they are written with textContent.

const LEVELS = ['view', 'edit', 'manage'];
const rank = (level) => (LEVELS.includes(level) ? LEVELS.indexOf(level) : LEVELS.length);
const fill = (template, values) => Object.entries(values).reduce((text, [key, value]) => text.replaceAll(`:${key}`, value), template || '');

function initRoleEditor(root) {
    const form = root.closest('form');
    const boxes = [...root.querySelectorAll('input[name="permissions[]"]')];
    const initial = new Map(boxes.map((box) => [box.value, box.checked]));
    const groups = [...root.querySelectorAll('[data-perm-group]')];
    const search = root.querySelector('[data-perm-search]');
    const onlyGranted = root.querySelector('[data-perm-only-granted]');
    const toggleAll = root.querySelector('[data-perm-toggle-all]');
    let submitting = false;

    root.querySelectorAll('[data-js-only]').forEach((element) => { element.hidden = false; });

    const setOpen = (group, open) => {
        group.querySelector('[data-perm-group-toggle]').setAttribute('aria-expanded', String(open));
        group.querySelector('.perm-group-body').hidden = !open;
        group.classList.toggle('is-open', open);
    };

    const groupBoxes = (group) => [...group.querySelectorAll('input[name="permissions[]"]')];

    // The level whose permissions are exactly the ticked ones, if any.
    const levelOf = (group) => {
        const all = groupBoxes(group);
        const held = all.filter((box) => box.checked);

        if (!held.length) {
            return 'none';
        }

        for (const button of group.querySelectorAll('.level[data-level]:not([data-level="none"]):not(:disabled)')) {
            const upTo = all.filter((box) => rank(box.dataset.level) <= rank(button.dataset.level));

            if (upTo.length === held.length && upTo.every((box) => box.checked)) {
                return button.dataset.level;
            }
        }

        return 'custom';
    };

    const update = () => {
        const granted = boxes.filter((box) => box.checked).length;
        root.querySelector('[data-granted-count]').textContent = fill(root.dataset.countTemplate, { granted, total: boxes.length });

        for (const group of groups) {
            const all = groupBoxes(group);
            const held = all.filter((box) => box.checked).length;
            const level = levelOf(group);

            group.querySelector('[data-group-count]').textContent = fill(root.dataset.groupTemplate, { granted: held, total: all.length });
            group.classList.toggle('has-grants', held > 0);
            const buttons = [...group.querySelectorAll('.level[data-level]')];
            buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.level === level)));
            // One stop per picker for the Tab key: the chosen level, or None.
            const current = buttons.find((button) => button.dataset.level === level) || buttons[0];
            buttons.forEach((button) => { button.tabIndex = button === current ? 0 : -1; });

            const custom = group.querySelector('[data-level-custom]');
            if (custom) {
                custom.hidden = level !== 'custom';
            }
        }

        // What saving would change.
        const added = boxes.filter((box) => box.checked && !initial.get(box.value));
        const removed = boxes.filter((box) => !box.checked && initial.get(box.value));
        const sensitive = added.filter((box) => 'sensitive' in box.dataset);
        const summary = root.querySelector('[data-diff-summary]');
        const list = root.querySelector('[data-diff-list]');

        const parts = [
            added.length && fill(root.dataset.addedTemplate, { count: added.length }),
            removed.length && fill(root.dataset.removedTemplate, { count: removed.length }),
            sensitive.length && fill(root.dataset.sensitiveTemplate, { count: sensitive.length }),
        ].filter(Boolean);

        summary.textContent = parts.length ? parts.join(' · ') : root.dataset.noChanges;
        root.classList.toggle('is-changed', parts.length > 0);
        root.querySelector('[data-diff-reset]').hidden = !parts.length;

        list.replaceChildren(...[
            ...added.map((box) => ['added', `+ ${box.dataset.label}`, 'sensitive' in box.dataset]),
            ...removed.map((box) => ['removed', `− ${box.dataset.label}`, false]),
        ].map(([kind, text, isSensitive]) => {
            const item = document.createElement('li');
            item.className = `diff-${kind}${isSensitive ? ' diff-sensitive' : ''}`;
            item.textContent = text;
            return item;
        }));
        list.hidden = !list.children.length;

        // Adding people or duplicating would discard the unsaved permissions: ask in the page.
        document.querySelectorAll('form[data-guard-unsaved]').forEach((other) => {
            if (parts.length) {
                other.dataset.confirm = root.dataset.unsavedText;
                other.dataset.confirmTitle = root.dataset.unsavedTitle;
                other.dataset.confirmAction = root.dataset.unsavedAction;
            } else {
                delete other.dataset.confirm;
            }
        });

        // Granting a sensitive permission asks first (see confirm.js).
        if (sensitive.length) {
            form.dataset.confirm = fill(root.dataset.confirmTemplate, { permissions: sensitive.map((box) => box.dataset.label).join(', ') });
            form.dataset.confirmTitle = root.dataset.confirmTitleText;
            form.dataset.confirmAction = root.dataset.confirmActionText;
        } else {
            delete form.dataset.confirm;
        }
    };

    const filter = () => {
        const query = (search?.value || '').trim().toLowerCase();
        const only = onlyGranted?.checked;
        let visible = 0;

        for (const group of groups) {
            let shown = 0;

            for (const row of group.querySelectorAll('[data-perm-row]')) {
                const box = row.querySelector('input');
                const match = (!query || row.dataset.search.includes(query)) && (!only || box.checked);
                row.hidden = !match;
                shown += match ? 1 : 0;
            }

            group.hidden = shown === 0;
            visible += shown;

            // A search opens the groups it finds something in.
            if (query || only) {
                setOpen(group, shown > 0);
            }
        }

        root.querySelector('[data-perm-none]').hidden = visible > 0;
    };

    for (const group of groups) {
        setOpen(group, !('collapsed' in group.dataset));
        group.querySelector('[data-perm-group-toggle]').addEventListener('click', () => setOpen(group, !group.classList.contains('is-open')));

        // Arrow keys move between the levels a group has.
        group.querySelector('.level-picker')?.addEventListener('keydown', (event) => {
            const buttons = [...group.querySelectorAll('.level[data-level]:not(:disabled)')];
            const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];

            if (step) {
                event.preventDefault();
                const next = buttons[(buttons.indexOf(document.activeElement) + step + buttons.length) % buttons.length];
                next.focus();
                next.click();
            }
        });

        group.querySelectorAll('.level[data-level]').forEach((button) => button.addEventListener('click', () => {
            for (const box of groupBoxes(group)) {
                if (!box.disabled) {
                    box.checked = button.dataset.level !== 'none' && rank(box.dataset.level) <= rank(button.dataset.level);
                }
            }
            update();
            filter();
        }));
    }

    root.addEventListener('change', (event) => {
        if (event.target.name === 'permissions[]') {
            update();
        }
        if (event.target === onlyGranted) {
            filter();
        }
    });
    search?.addEventListener('input', filter);
    root.querySelector('[data-perm-show-keys]')?.addEventListener('change', (event) => root.classList.toggle('show-keys', event.target.checked));

    toggleAll?.addEventListener('click', () => {
        const open = !groups.every((group) => group.classList.contains('is-open'));
        groups.forEach((group) => setOpen(group, open));
        toggleAll.textContent = open ? toggleAll.dataset.collapse : toggleAll.dataset.expand;
    });

    root.querySelector('[data-diff-reset]').addEventListener('click', () => {
        boxes.forEach((box) => { box.checked = initial.get(box.value); });
        update();
        filter();
    });

    // Leaving with unsaved permissions asks the browser's own question.
    form.addEventListener('submit', () => { submitting = true; });
    document.addEventListener('confirm:accepted', () => { submitting = true; });
    window.addEventListener('beforeunload', (event) => {
        if (!submitting && root.classList.contains('is-changed')) {
            event.preventDefault();
        }
    });

    update();
}

// A search field that narrows a list: [data-filter-list] holds [data-filter-input]
// and [data-filter-item="searchable text"], optionally in [data-filter-group].
function initFilterList(root) {
    const input = root.querySelector('[data-filter-input]');

    if (!input) {
        return;
    }

    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;

        for (const item of root.querySelectorAll('[data-filter-item]')) {
            item.hidden = Boolean(query) && !item.dataset.filterItem.includes(query);
            visible += item.hidden ? 0 : 1;
        }

        for (const group of root.querySelectorAll('[data-filter-group]')) {
            group.hidden = ![...group.querySelectorAll('[data-filter-item]')].some((item) => !item.hidden);
        }

        const empty = root.querySelector('[data-filter-empty]');
        if (empty) {
            empty.hidden = visible > 0;
        }
    });
}

// A form that answers as soon as a choice changes; at most data-max-checked boxes.
function initAutoSubmit(form) {
    form.querySelectorAll('[data-hide-when-auto]').forEach((element) => { element.hidden = true; });

    const limit = (fieldset) => {
        const max = Number(fieldset.dataset.maxChecked);
        const boxes = [...fieldset.querySelectorAll('input[type="checkbox"]')];
        const full = boxes.filter((box) => box.checked).length >= max;
        boxes.forEach((box) => { box.disabled = full && !box.checked; });
    };

    form.querySelectorAll('[data-max-checked]').forEach(limit);

    form.addEventListener('change', (event) => {
        const fieldset = event.target.closest('[data-max-checked]');
        if (fieldset) {
            limit(fieldset);
        }
        if (event.target.matches('select, input[type="checkbox"]')) {
            form.requestSubmit();
        }
    });
}

export function initAccess() {
    // "/" puts the cursor in the page's search field, as on many lists.
    const shortcut = document.querySelector('[data-shortcut="/"]');
    document.addEventListener('keydown', (event) => {
        if (shortcut && event.key === '/' && !event.target.closest('input, textarea, select, [contenteditable]')) {
            event.preventDefault();
            shortcut.focus();
        }
    });

    // Long lists of the review show the first entries; the rest on request.
    document.querySelectorAll('[data-show-later]').forEach((button) => button.addEventListener('click', () => {
        button.parentElement.querySelectorAll('[data-later]').forEach((item) => { item.hidden = false; });
        button.remove();
    }));

    document.querySelectorAll('[data-role-editor]').forEach(initRoleEditor);
    document.querySelectorAll('[data-filter-list]').forEach(initFilterList);
    document.querySelectorAll('form[data-auto-submit]').forEach(initAutoSubmit);
}
