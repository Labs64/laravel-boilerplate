// The package builds its tables with English texts. This sets the translated
// ones, which the page provides, on the tables it has built.
export async function translateTables(labels) {
    const { default: DataTable } = await import('datatables.net');

    for (const table of document.querySelectorAll('table[data-datatable]')) {
        if (!DataTable.isDataTable(table)) {
            continue;
        }

        const api = new DataTable.Api(table);
        const language = api.settings()[0].language;

        Object.assign(language, {
            search: '',
            searchPlaceholder: labels.search,
            info: labels.info,
            infoEmpty: labels.infoEmpty,
            infoFiltered: labels.infoFiltered,
            zeroRecords: labels.zeroRecords,
            emptyTable: labels.emptyTable,
            processing: labels.processing,
        });

        // The column of row buttons has no title: name it for screen readers.
        for (const th of table.querySelectorAll('thead th')) {
            if (!th.textContent.trim() && labels.actions) {
                const name = document.createElement('span');
                name.className = 'visually-hidden';
                name.textContent = labels.actions;
                th.append(name);
            }
        }

        const search = table.closest('.dt-container')?.querySelector('.dt-search input');

        search?.setAttribute('placeholder', labels.search);
        search?.setAttribute('aria-label', labels.searchLabel);

        // DataTables copies the text of the line "Showing 1 to 10 of 50" when it
        // builds it, so after each draw that line is written again from ours.
        const info = table.closest('.dt-container')?.querySelector('.dt-info');
        const writeInfo = () => {
            const page = api.page.info();
            const template = page.recordsDisplay ? labels.info : labels.infoEmpty;
            const filtered = page.recordsDisplay !== page.recordsTotal ? ` ${labels.infoFiltered}` : '';

            if (info) {
                info.textContent = (template + filtered)
                    .replaceAll('_START_', page.start + 1)
                    .replaceAll('_END_', page.end)
                    .replaceAll('_TOTAL_', page.recordsDisplay)
                    .replaceAll('_MAX_', page.recordsTotal);
            }
        };

        api.on('draw', writeInfo);
        // Draw again, in the same place, to show the new texts.
        api.draw(false);
    }
}
