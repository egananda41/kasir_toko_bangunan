<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'UD Sumber Rejeki') ?> — Sistem Penjualan &amp; Keuangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<script>
    if (localStorage.getItem('themeMode') === 'dark') {
        document.body.classList.add('dark-mode');
    }
</script>
<div class="app-wrapper" id="appWrapper">
    <?= $this->include('partials/sidebar') ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-main">
        <?= $this->include('partials/topbar') ?>

        <main class="app-content">
            <?= $this->include('partials/module_tabs') ?>
            <?= $this->include('partials/flash_messages') ?>
            <?= $this->renderSection('content') ?>
        </main>

        <footer class="px-4 py-2 border-top bg-white text-muted small d-flex justify-content-between no-print">
            <span>&copy; <?= date('Y') ?> UD Sumber Rejeki — Sistem Informasi Penjualan &amp; Keuangan</span>
            <span>Peran aktif: <strong><?= esc(session()->get('role_name') ?? '-') ?></strong></span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script src="<?= base_url('assets/js/interactive-table.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar Toggle (Hamburger in Topbar + Collapse button in Sidebar)
    const wrapper = document.getElementById('appWrapper');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtns = document.querySelectorAll('#sidebarToggle, #sidebarCollapseBtn');

    if (wrapper && localStorage.getItem('sidebarCollapsed') === '1' && window.innerWidth >= 992) {
        wrapper.classList.add('sidebar-collapsed');
    }

    function handleSidebarToggle() {
        if (window.innerWidth >= 992) {
            wrapper.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', wrapper.classList.contains('sidebar-collapsed') ? '1' : '0');
        } else {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        }
    }

    toggleBtns.forEach(btn => btn.addEventListener('click', handleSidebarToggle));
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // 2. Light / Dark Mode Toggle (Mode Tampilan)
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeIcon = document.getElementById('themeToggleIcon');
    function syncThemeIcon() {
        if (!themeIcon) return;
        const isDark = document.body.classList.contains('dark-mode');
        themeIcon.className = isDark ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-fill';
    }
    syncThemeIcon();
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function () {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('themeMode', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
            syncThemeIcon();
        });
    }

    // 3. Live Clock (WIB) in Topbar
    const clockEl = document.getElementById('liveClockWib');
    if (clockEl) {
        const updateClock = () => {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            clockEl.textContent = `${hh}:${mm}:${ss} WIB`;
        };
        updateClock();
        setInterval(updateClock, 1000);
    }

    // 4. Global Date Range Picker (Flatpickr)
    if (typeof flatpickr !== 'undefined') {
        document.querySelectorAll('[data-daterange-wrapper]').forEach(group => {
            const visibleInput = group.querySelector('.js-daterange-picker');
            const startInput = group.querySelector('input[name="start_date"]');
            const endInput = group.querySelector('input[name="end_date"]');
            if (!visibleInput || !startInput || !endInput) return;

            const defStart = visibleInput.dataset.start || startInput.value;
            const defEnd = visibleInput.dataset.end || endInput.value;

            flatpickr(visibleInput, {
                mode: 'range',
                locale: 'id',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                defaultDate: defStart && defEnd ? [defStart, defEnd] : null,
                onReady: function (selectedDates, dateStr, instance) {
                    if (instance.altInput) {
                        instance.altInput.className = visibleInput.className;
                        instance.altInput.readOnly = true;
                    }
                },
                onClose: function (selectedDates, dateStr, instance) {
                    if (selectedDates.length === 2) {
                        startInput.value = instance.formatDate(selectedDates[0], 'Y-m-d');
                        endInput.value = instance.formatDate(selectedDates[1], 'Y-m-d');
                    } else if (selectedDates.length === 1) {
                        const d = instance.formatDate(selectedDates[0], 'Y-m-d');
                        startInput.value = d;
                        endInput.value = d;
                    }
                }
            });
        });
    }

    // 5. Global Bootstrap Tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
    });

    // 6. Global Rupiah Auto-Format Input (.js-rupiah-input)
    // Displays "1.000", syncs raw integer to hidden input, ArrowUp/ArrowDown steps by Rp 1.000
    function initRupiahInput(displayEl) {
        if (displayEl.dataset.rpInit === '1') return;
        displayEl.dataset.rpInit = '1';
        const targetId = displayEl.dataset.target;
        const rawEl = targetId ? document.getElementById(targetId) : displayEl.parentElement.querySelector('input[type="hidden"]');
        if (!rawEl) return;

        const fmt = n => Math.max(0, Math.round(Number(n) || 0)).toLocaleString('id-ID');
        const parse = s => {
            const d = String(s || '').replace(/\D/g, '');
            return d ? parseInt(d, 10) : 0;
        };

        // Initial sync
        const initVal = parse(rawEl.value || displayEl.value);
        rawEl.value = displayEl.dataset.allowEmpty === '1' && displayEl.value.trim() === '' ? '' : initVal;
        displayEl.value = displayEl.dataset.allowEmpty === '1' && displayEl.value.trim() === '' ? '' : fmt(initVal);

        displayEl.addEventListener('input', function () {
            if (this.dataset.allowEmpty === '1' && this.value.trim() === '') {
                rawEl.value = '';
                return;
            }
            const v = parse(this.value);
            rawEl.value = v;
            this.value = fmt(v);
        });

        displayEl.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                e.preventDefault();
                const step = parseInt(this.dataset.step || '1000', 10);
                const cur = parse(this.value);
                const next = e.key === 'ArrowUp' ? cur + step : Math.max(0, cur - step);
                rawEl.value = next;
                this.value = fmt(next);
            }
        });

        displayEl.addEventListener('focus', function () {
            if (parse(this.value) === 0) this.select();
        });
    }

    window.initRupiahInput = initRupiahInput;
    document.querySelectorAll('.js-rupiah-input').forEach(initRupiahInput);

    // 7. Auto-append red '*' to labels of all [required] inputs/selects/textareas
    document.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
        if (field.type === 'hidden') return;
        const container = field.closest('[class*="col-"], .mb-3, .mb-4, .mb-2, .mb-0') || field.parentElement;
        if (!container) return;
        const label = container.querySelector('label.form-label, label.form-check-label');
        if (!label || label.querySelector('.req-star, .text-danger')) return;

        const star = document.createElement('span');
        star.className = 'text-danger fw-bold ms-1 req-star';
        star.textContent = '*';

        const tooltipIcon = label.querySelector('[data-bs-toggle="tooltip"]');
        if (tooltipIcon) {
            label.insertBefore(star, tooltipIcon);
        } else {
            label.appendChild(star);
        }
    });
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
