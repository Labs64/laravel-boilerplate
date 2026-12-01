// Command palette (Cmd+K / Ctrl+K) over the pages of this application.
// Markup and class names follow the Gentelella design system.

const element = (tag, className, text) => {
    const node = document.createElement(tag);

    node.className = className;

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
};

// Page addresses are read from the document, so only web addresses are opened:
// a "javascript:" address would run as code.
const openPage = ({ href, external }) => {
    const url = new URL(href, window.location.href);

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    if (external) {
        window.open(url.href, '_blank', 'noopener');
    } else {
        window.location.assign(url.href);
    }
};

export function initPalette({ pages, labels, actions }) {
    const entries = [
        ...pages.map((page) => ({ ...page, run: () => openPage(page) })),
        ...actions.map((action) => ({ ...action, section: labels.actions })),
    ];

    const backdrop = element('div', 'cmdk-backdrop');
    const dialog = element('div', 'cmdk-dialog');
    const inputRow = element('div', 'cmdk-input-wrap');
    const input = element('input', 'cmdk-input');
    const list = element('div', 'cmdk-list');
    let matches = [];
    let active = 0;
    let previousFocus = null;

    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-label', labels.title);
    input.type = 'text';
    input.placeholder = labels.placeholder;
    input.autocomplete = 'off';
    input.setAttribute('aria-label', labels.placeholder);
    list.setAttribute('role', 'listbox');
    inputRow.append(input, element('kbd', 'cmdk-esc', 'esc'));
    dialog.append(inputRow, list);
    backdrop.append(dialog);

    const close = () => {
        backdrop.remove();
        previousFocus?.focus();
    };

    const run = (entry) => {
        close();
        entry?.run();
    };

    const render = () => {
        const nodes = [];
        let section = null;

        matches.forEach((entry, index) => {
            if (entry.section !== section) {
                section = entry.section;
                nodes.push(element('div', 'cmdk-section', section));
            }

            const button = element('button', `cmdk-item${index === active ? ' active' : ''}`);

            button.type = 'button';
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', String(index === active));
            button.append(element('span', 'cmdk-item-label', entry.label));
            button.addEventListener('click', () => run(entry));
            nodes.push(button);
        });

        list.replaceChildren(...(nodes.length ? nodes : [element('div', 'cmdk-empty', labels.empty)]));
        list.querySelector('.cmdk-item.active')?.scrollIntoView({ block: 'nearest' });
    };

    const filter = () => {
        const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);

        matches = entries.filter((entry) => {
            const text = `${entry.label} ${entry.section}`.toLowerCase();

            return words.every((word) => text.includes(word));
        });
        active = 0;
        render();
    };

    const open = () => {
        previousFocus = document.activeElement;
        document.body.append(backdrop);
        input.value = '';
        filter();
        input.focus();
    };

    input.addEventListener('input', filter);
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();

            if (matches.length) {
                active = (active + (event.key === 'ArrowDown' ? 1 : -1) + matches.length) % matches.length;
                render();
            }
        } else if (event.key === 'Enter') {
            event.preventDefault();
            run(matches[active]);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab') {
            // Focus stays in the search field; the arrow keys move through the list.
            event.preventDefault();
        }
    });
    backdrop.addEventListener('click', (event) => event.target === backdrop && close());

    document.addEventListener('keydown', (event) => {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();

            if (backdrop.isConnected) {
                close();
            } else {
                open();
            }
        }
    });

    return open;
}
