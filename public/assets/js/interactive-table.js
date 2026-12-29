/**
 * Interactive Table Engine — Search, Column Sort, Pagination, CSV & PDF Export
 * Auto-enhances any <table class="table"> inside .card-clean (unless data-no-interactive="true").
 */
(function () {
    'use strict';

    function exportToPdf(title, headRow, bodyRows, footRows) {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            alert('Library PDF belum termuat. Periksa koneksi internet Anda.');
            return;
        }
        const { jsPDF } = window.jspdf;
        const orientation = headRow.length > 6 ? 'landscape' : 'portrait';
        const doc = new jsPDF({ orientation, unit: 'pt', format: 'a4' });

        const cleanTitle = title || document.title.split('—')[0].trim() || 'Laporan';
        const nowStr = new Date().toLocaleString('id-ID');

        doc.setFontSize(14);
        doc.setTextColor(24, 76, 154);
        doc.text('UD SUMBER REJEKI', 40, 38);

        doc.setFontSize(11);
        doc.setTextColor(15, 23, 42);
        doc.text(cleanTitle, 40, 56);

        doc.setFontSize(8.5);
        doc.setTextColor(100, 116, 139);
        doc.text('Dicetak: ' + nowStr, 40, 70);

        doc.autoTable({
            startY: 82,
            head: [headRow],
            body: bodyRows,
            foot: footRows && footRows.length ? footRows : undefined,
            styles: { fontSize: 8.5, cellPadding: 5, textColor: [15, 23, 42] },
            headStyles: { fillColor: [24, 76, 154], textColor: [255, 255, 255], fontStyle: 'bold' },
            footStyles: { fillColor: [241, 245, 249], textColor: [15, 23, 42], fontStyle: 'bold' },
            alternateRowStyles: { fillColor: [248, 250, 252] },
            margin: { left: 40, right: 40 },
            didDrawPage: function (data) {
                const pageCount = doc.internal.getNumberOfPages();
                doc.setFontSize(8);
                doc.setTextColor(100, 116, 139);
                doc.text(
                    'Halaman ' + data.pageNumber + ' / ' + pageCount,
                    doc.internal.pageSize.getWidth() - 40,
                    doc.internal.pageSize.getHeight() - 20,
                    { align: 'right' }
                );
            }
        });

        const filename = cleanTitle.toLowerCase().replace(/[^a-z0-9]+/g, '_') + '.pdf';
        doc.save(filename);
    }

    window.exportTableToPdf = function (tableEl, customTitle) {
        if (!tableEl) return;
        const headers = Array.from(tableEl.querySelectorAll('thead th'));
        const colIndices = [];
        const headRow = [];
        headers.forEach((th, idx) => {
            if (th.textContent.trim().toLowerCase() !== 'aksi') {
                colIndices.push(idx);
                headRow.push(th.textContent.replace(/\s+/g, ' ').trim());
            }
        });

        const bodyRows = Array.from(tableEl.querySelectorAll('tbody tr')).map(tr => {
            const cells = Array.from(tr.children);
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                return [{ content: cells[0].textContent.trim(), colSpan: headRow.length }];
            }
            return colIndices.map(i => (cells[i]?.textContent || '').replace(/\s+/g, ' ').trim());
        });

        exportToPdf(customTitle, headRow, bodyRows, []);
    };

    function parseSortValue(text) {
        const clean = (text || '').trim();
        const dMatch = clean.match(/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?/);
        if (dMatch) {
            return new Date(
                parseInt(dMatch[3], 10),
                parseInt(dMatch[2], 10) - 1,
                parseInt(dMatch[1], 10),
                parseInt(dMatch[4] || '0', 10),
                parseInt(dMatch[5] || '0', 10)
            ).getTime();
        }
        const numMatch = clean.match(/^(-?)(?:Rp\s*)?([\d.]+)(?:,(\d+))?/i);
        if (numMatch && /^(-?)(?:Rp\s*)?[\d.,]+(\s+[a-zA-Z]+)?$/i.test(clean)) {
            const sign = numMatch[1] === '-' ? -1 : 1;
            const intPart = numMatch[2].replace(/\./g, '');
            const decPart = numMatch[3] ? '.' + numMatch[3] : '';
            const num = parseFloat(intPart + decPart);
            if (!isNaN(num)) return sign * num;
        }
        return clean.toLowerCase();
    }

    function enhanceTable(table) {
        if (table.dataset.interactiveInit === '1') return;
        const tbody = table.querySelector('tbody');
        const thead = table.querySelector('thead');
        if (!tbody || !thead) return;

        const allRows = Array.from(tbody.querySelectorAll('tr'));
        if (allRows.length === 0 || (allRows.length === 1 && allRows[0].querySelector('td[colspan]'))) {
            return;
        }

        table.dataset.interactiveInit = '1';
        const container = table.closest('.table-responsive') || table.parentElement;

        let filteredRows = allRows.slice();
        let currentPage = 1;
        let perPage = parseInt(table.dataset.perPage || '10', 10);
        let sortCol = -1;
        let sortDir = 'asc';

        const toolbar = document.createElement('div');
        toolbar.className = 'itable-toolbar no-print';
        toolbar.innerHTML = `
            <div class="d-flex align-items-center gap-2 small text-muted">
                <span>Tampilkan</span>
                <select class="form-select form-select-sm itable-perpage" style="width:auto;">
                    <option value="10" ${perPage === 10 ? 'selected' : ''}>10</option>
                    <option value="25" ${perPage === 25 ? 'selected' : ''}>25</option>
                    <option value="50" ${perPage === 50 ? 'selected' : ''}>50</option>
                    <option value="999999">Semua</option>
                </select>
                <span>data</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width:220px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control border-start-0 itable-search" placeholder="Cari di tabel...">
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary itable-export" title="Ekspor ke CSV">
                    <i class="bi bi-filetype-csv me-1"></i>CSV
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger itable-export-pdf" title="Ekspor ke PDF">
                    <i class="bi bi-filetype-pdf me-1"></i>PDF
                </button>
            </div>
        `;

        const footer = document.createElement('div');
        footer.className = 'itable-footer no-print';
        footer.innerHTML = `
            <div class="itable-info"></div>
            <nav><ul class="pagination pagination-sm mb-0 itable-pager"></ul></nav>
        `;

        container.parentNode.insertBefore(toolbar, container);
        container.parentNode.insertBefore(footer, container.nextSibling);

        const searchInput = toolbar.querySelector('.itable-search');
        const perPageSelect = toolbar.querySelector('.itable-perpage');
        const exportCsvBtn = toolbar.querySelector('.itable-export');
        const exportPdfBtn = toolbar.querySelector('.itable-export-pdf');
        const infoEl = footer.querySelector('.itable-info');
        const pagerEl = footer.querySelector('.itable-pager');

        const headers = Array.from(thead.querySelectorAll('th'));
        headers.forEach((th, idx) => {
            const label = th.textContent.trim().toLowerCase();
            if (label === 'aksi' || label === '' || th.dataset.nosort === 'true') return;
            th.classList.add('sortable');
            th.addEventListener('click', () => {
                if (sortCol === idx) {
                    sortDir = sortDir === 'asc' ? 'desc' : 'asc';
                } else {
                    sortCol = idx;
                    sortDir = 'asc';
                }
                headers.forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
                th.classList.add(sortDir === 'asc' ? 'sort-asc' : 'sort-desc');
                applySort();
                currentPage = 1;
                render();
            });
        });

        function applySort() {
            if (sortCol < 0) return;
            filteredRows.sort((a, b) => {
                const va = parseSortValue(a.children[sortCol]?.textContent || '');
                const vb = parseSortValue(b.children[sortCol]?.textContent || '');
                if (typeof va === 'number' && typeof vb === 'number') {
                    return sortDir === 'asc' ? va - vb : vb - va;
                }
                return sortDir === 'asc'
                    ? String(va).localeCompare(String(vb), 'id')
                    : String(vb).localeCompare(String(va), 'id');
            });
        }

        function render() {
            const total = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(total / perPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * perPage;
            const endIdx = Math.min(startIdx + perPage, total);

            allRows.forEach(r => (r.style.display = 'none'));

            const oldEmpty = tbody.querySelector('tr.itable-empty-row');
            if (oldEmpty) oldEmpty.remove();

            if (total === 0) {
                const tr = document.createElement('tr');
                tr.className = 'itable-empty-row';
                tr.innerHTML = `<td colspan="${headers.length}" class="text-center text-muted py-4">Tidak ada data yang cocok dengan pencarian.</td>`;
                tbody.appendChild(tr);
                infoEl.textContent = 'Menampilkan 0 dari 0 data';
            } else {
                const frag = document.createDocumentFragment();
                filteredRows.slice(startIdx, endIdx).forEach(r => {
                    r.style.display = '';
                    frag.appendChild(r);
                });
                tbody.appendChild(frag);
                infoEl.textContent = `Menampilkan ${startIdx + 1} - ${endIdx} dari ${total} data`;
            }

            pagerEl.innerHTML = '';
            if (totalPages > 1) {
                const addBtn = (label, page, disabled, active) => {
                    const li = document.createElement('li');
                    li.className = `page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}`;
                    li.innerHTML = `<button type="button" class="page-link">${label}</button>`;
                    if (!disabled && !active) {
                        li.querySelector('button').addEventListener('click', () => {
                            currentPage = page;
                            render();
                        });
                    }
                    pagerEl.appendChild(li);
                };

                addBtn('&laquo;', currentPage - 1, currentPage === 1, false);
                for (let p = 1; p <= totalPages; p++) {
                    if (p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
                        addBtn(String(p), p, false, p === currentPage);
                    } else if (Math.abs(p - currentPage) === 2) {
                        const li = document.createElement('li');
                        li.className = 'page-item disabled';
                        li.innerHTML = '<span class="page-link">...</span>';
                        pagerEl.appendChild(li);
                    }
                }
                addBtn('&raquo;', currentPage + 1, currentPage === totalPages, false);
            }
        }

        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase().trim();
            filteredRows = q === ''
                ? allRows.slice()
                : allRows.filter(r => r.textContent.toLowerCase().includes(q));
            applySort();
            currentPage = 1;
            render();
        });

        perPageSelect.addEventListener('change', () => {
            perPage = parseInt(perPageSelect.value, 10) || 10;
            currentPage = 1;
            render();
        });

        function getExportColumns() {
            const colIndices = [];
            const headRow = [];
            headers.forEach((th, idx) => {
                if (th.textContent.trim().toLowerCase() !== 'aksi') {
                    colIndices.push(idx);
                    headRow.push(th.textContent.replace(/\s+/g, ' ').trim());
                }
            });
            return { colIndices, headRow };
        }

        exportCsvBtn.addEventListener('click', () => {
            const { colIndices, headRow } = getExportColumns();
            const csvRows = [headRow.map(h => '"' + h.replace(/"/g, '""') + '"').join(',')];
            filteredRows.forEach(tr => {
                const cells = colIndices.map(i => {
                    const txt = (tr.children[i]?.textContent || '').replace(/\s+/g, ' ').trim();
                    return '"' + txt.replace(/"/g, '""') + '"';
                });
                csvRows.push(cells.join(','));
            });
            const blob = new Blob(["\uFEFF" + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = (document.title.split('—')[0].trim().toLowerCase().replace(/[^a-z0-9]+/g, '_') || 'data') + '.csv';
            a.click();
        });

        exportPdfBtn.addEventListener('click', () => {
            const { colIndices, headRow } = getExportColumns();
            const bodyRows = filteredRows.map(tr =>
                colIndices.map(i => (tr.children[i]?.textContent || '').replace(/\s+/g, ' ').trim())
            );
            const tfootRows = Array.from(table.querySelectorAll('tfoot tr')).map(tr => {
                const cells = Array.from(tr.children);
                if (cells.length === headRow.length) {
                    return cells.map(c => c.textContent.replace(/\s+/g, ' ').trim());
                }
                const firstText = cells[0]?.textContent.replace(/\s+/g, ' ').trim() || '';
                const rest = cells.slice(1).map(c => c.textContent.replace(/\s+/g, ' ').trim());
                const padCount = Math.max(0, headRow.length - 1 - rest.length);
                return [firstText, ...Array(padCount).fill(''), ...rest];
            });

            exportToPdf(document.title.split('—')[0].trim(), headRow, bodyRows, tfootRows);
        });

        render();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.card-clean table.table').forEach(table => {
            if (table.dataset.noInteractive === 'true' || table.id === 'catalogTable' || table.id === 'itemsTable' || table.id === 'convTable' || table.id === 'returnItemsTable') {
                return;
            }
            enhanceTable(table);
        });
    });
})();
