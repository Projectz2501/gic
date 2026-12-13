const textRenderer = DataTable.render.text();
const tableLanguage = JSON.parse(document.body.dataset.gicDatatables);

function listColumn(header) {
    const field = header.dataset.field;
    if (field === 'actions') {
        return { data: field, orderable: false, searchable: false };
    }

    if (header.hasAttribute('data-record-link')) {
        return {
            data: field,
            render(value, type, row) {
                if (type !== 'display' || !row.viewUrl) {
                    return type === 'display' ? textRenderer.display(value) : value;
                }

                const link = document.createElement('a');
                link.href = row.viewUrl;
                link.textContent = value;
                return link;
            },
        };
    }

    return { data: field, render: textRenderer };
}

for (const list of document.querySelectorAll('[data-datatable-list]')) {
    const table = list.querySelector('[data-datatable-url]');
    const error = list.querySelector('[data-list-error]');
    const headers = Array.from(table.tHead.rows[0].cells);
    const mobileCards = table.hasAttribute('data-mobile-cards');
    let latestDraw = 0;

    const dataTable = new DataTable(table, {
        serverSide: true,
        processing: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        displayStart: Number(table.dataset.start),
        columns: headers.map(listColumn),
        createdRow(row) {
            if (!mobileCards) {
                return;
            }

            row.setAttribute('role', 'row');
            Array.from(row.cells).forEach((cell, index) => {
                const header = headers[index];
                const recordLink = header.hasAttribute('data-record-link');
                const actions = header.dataset.field === 'actions';
                cell.setAttribute('role', recordLink ? 'rowheader' : 'cell');
                cell.classList.add(recordLink ? 'gic-content-name' : actions ? 'gic-content-actions' : 'gic-content-meta');
                if (!recordLink && !actions) {
                    cell.dataset.mobileLabel = header.textContent.trim();
                }
            });
        },
        language: {
            ...tableLanguage,
            emptyTable: table.dataset.empty,
            zeroRecords: table.dataset.noMatches,
        },
        ajax(request, draw) {
            latestDraw = request.draw;
            error.hidden = true;

            return DataTable.ajax({
                url: table.dataset.datatableUrl,
                type: 'GET',
                dataType: 'json',
                data: request,
                cache: false,
                success(response) {
                    draw(response);
                },
                error() {
                    if (request.draw === latestDraw) {
                        error.hidden = false;
                    }
                    draw({ draw: request.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                },
            });
        },
    });

    const sortControl = list.querySelector('[data-list-sort]');
    if (sortControl) {
        const sortSelect = sortControl.querySelector('select');
        sortControl.hidden = false;
        sortSelect.addEventListener('change', () => {
            const [column, direction] = sortSelect.value.split(':');
            dataTable.order([Number(column), direction]).draw();
        });
        dataTable.on('order', () => {
            const [column, direction] = dataTable.order()[0] ?? [0, 'asc'];
            sortSelect.value = [column, direction || 'asc'].join(':');
        });
    }

    list.querySelector('[data-list-fallback]').hidden = true;
}
