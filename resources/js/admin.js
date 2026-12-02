// Behaviour shared by every admin page.
import { mountShell } from 'gentelella/v4/shell';
import { initTables } from 'gentelella/v4/tables';
import { initAccess } from './access';
import { confirmForms } from './confirm';
import './forms';
import { initPalette } from './palette';
import { translateTables } from './tables';
import { initTour } from './tour';

const shell = JSON.parse(document.getElementById('admin-shell').textContent);

// Sidebar (drawer, rail, submenus) and the light/dark switch.
mountShell();

// Command palette: Cmd+K / Ctrl+K, or the search button in the top bar.
const openPalette = initPalette({
    pages: shell.pages,
    labels: shell.labels.palette,
    actions: [
        { label: shell.labels.palette.theme, run: () => document.querySelector('.theme-toggle')?.click() },
        { label: shell.labels.palette.logout, run: () => document.getElementById('logout-form')?.requestSubmit() },
    ],
});

document.querySelector('[data-open-palette]')?.addEventListener('click', openPalette);

// Server-side tables of the CRUD screens (table[data-datatable]). The export
// button needs a place and a translated text, so provide both before the
// tables start.
for (const table of document.querySelectorAll('table[data-export-url]')) {
    const card = table.closest('.card');

    if (card && !card.querySelector('[data-export-btn]')) {
        const header = document.createElement('div');
        const button = document.createElement('button');

        header.className = 'card-header table-tools';
        header.dataset.generated = '';
        button.type = 'button';
        button.className = 'btn btn-outline btn-sm';
        button.dataset.exportBtn = '';
        button.textContent = shell.labels.export;
        header.append(button);
        card.prepend(header);
    }
}

// Once the tables are built, the button moves into their search row, and their
// texts are replaced by the translated ones: the tables of the package are
// built with English texts.
initTables().then(async () => {
    if (document.querySelector('table[data-datatable]')) {
        await translateTables(shell.labels.tables);
    }

    for (const header of document.querySelectorAll('.card-header.table-tools[data-generated]')) {
        const toolbar = header.parentElement.querySelector('.dt-container .dt-layout-row');
        const button = header.querySelector('[data-export-btn]');

        if (toolbar && button) {
            toolbar.prepend(button);
            header.remove();
        }
    }
});

// Close the account menu when clicking elsewhere or pressing Escape.
const userMenu = document.querySelector('.user-menu');

document.addEventListener('click', (event) => {
    if (userMenu?.open && !userMenu.contains(event.target)) {
        userMenu.open = false;
    }
});
document.addEventListener('keydown', (event) => {
    if (userMenu?.open && event.key === 'Escape') {
        userMenu.open = false;
    }
});

// Forms with data-confirm="question" ask before they are submitted.
confirmForms(shell.labels.confirm);

// Roles and permissions: the permission editor, list filters, the comparison.
initAccess();

// Guided tour of the page, when it has one.
initTour();
