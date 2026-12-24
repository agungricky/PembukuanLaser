function updateTableInfo(
    api,
    infoSelector = '#tableInfo',
    footerSelector = '#footerInfo'
) {
    const info = api.page.info();
    const format = value => Number(value).toLocaleString('id-ID');
    const text = info.recordsDisplay > 0
        ? format(info.start + 1) +
            '–' +
            format(info.end) +
            ' dari ' +
            format(info.recordsDisplay) +
            ' pesanan'

        : '0 pesanan';

    const tableInfo = document.querySelector(infoSelector);
    const footerInfo = document.querySelector(footerSelector);
    if (tableInfo) {
        tableInfo.textContent = text;
    }

    if (footerInfo) {
        footerInfo.textContent = 'Menampilkan ' + text;
    }
}

function renderPagination(api, selector = '#paginationTable') {
    const pagination = document.querySelector(selector);
    if (!pagination) return;
    const info = api.page.info();
    const current = info.page + 1;
    const total = info.pages;
    const isFirst = current === 1;
    const isLast = current >= total;

    if (total <= 1) {
        pagination.innerHTML = '';
        pagination.onclick = null;
        return;
    }

    let html = '';
    function button(page, label, disabled = false, active = false) {
        return `
            <li class="page-item
                ${disabled ? 'disabled' : ''}
                ${active ? 'active' : ''}">
                <button type="button"
                    class="page-link rounded-1 shadow-none p-0
                        d-flex align-items-center justify-content-center
                        ${active ? 'bg-primary text-white border-primary' : 'bg-white text-secondary'}"
                    style="width: 28px; height: 28px; font-size: 12px;"
                    data-page="${page}"
                    ${disabled ? 'disabled' : ''}
                    ${active ? 'aria-current="page"' : ''}>
                    ${label}
                </button>
            </li>
        `;
    }

    function dots() {
        return `
            <li class="page-item disabled">
                <span class="page-link border-0 bg-transparent p-0
                    d-flex align-items-center justify-content-center"
                    style="width: 28px; height: 28px; font-size: 12px;">
                    ...
                </span>
            </li>
        `;
    }

    html += button('first', '&laquo;', isFirst);
    html += button('previous', '&lsaquo;', isFirst);
    const pages = new Set([1, total]);
    if (total <= 5) {
        for (let i = 1; i <= total; i++) {
            pages.add(i);
        }
    } else if (current <= 3) {
        pages.add(2);
        pages.add(3);
    } else if (current >= total - 2) {
        pages.add(total - 2);
        pages.add(total - 1);
    } else {
        pages.add(current - 1);
        pages.add(current);
        pages.add(current + 1);
    }

    const sortedPages = [...pages].sort((a, b) => a - b);
    let previous = 0;
    sortedPages.forEach(function(page) {
        if (previous && page - previous > 1) {
            if (page - previous === 2) {
                html += button(previous, previous + 1);
            } else {
                html += dots();
            }
        }

        html += button(page - 1, page, false, page === current);
        previous = page;
    });

    html += button('next', '&rsaquo;', isLast);
    html += button('last', '&raquo;', isLast);
    pagination.innerHTML = html;

    pagination.onclick = function(event) {
        const button = event.target.closest('button.page-link');
        if (!button || button.disabled) return;
        const page = button.dataset.page;
        if (['first', 'previous', 'next', 'last'].includes(page)) {
            api.page(page).draw('page');
        } else {
            api.page(Number(page)).draw('page');
        }
    };
}