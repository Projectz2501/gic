const textRenderer = DataTable.render.text();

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
    let latestDraw = 0;

    new DataTable(table, {
        serverSide: true,
        processing: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        displayStart: Number(table.dataset.start),
        columns: Array.from(table.tHead.rows[0].cells, listColumn),
        language: {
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

    list.querySelector('[data-list-fallback]').hidden = true;
}
