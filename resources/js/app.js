import './bootstrap';
import {
    Chart,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';
import {
    createIcons,
    LayoutDashboard,
    MapPin,
    Package,
    Warehouse,
    Truck,
    ShoppingCart,
    HardHat,
    Car,
    SlidersHorizontal,
    ArrowLeftRight,
    ArrowLeft,
    ArrowRight,
    Check,
    Layers,
    Image,
    Upload,
    AlignLeft,
    CircleDollarSign,
    FileBarChart,
    CalendarCheck,
    Clock,
    TrendingUp,
    ScrollText,
    Users,
    Settings,
    Bell,
    Menu,
    X,
    ChevronDown,
    Inbox,
    LogIn,
    LogOut,
    Info,
    CircleCheck,
    TriangleAlert,
    CircleAlert,
    Construction,
    Search,
    Plus,
    Pencil,
    Eye,
    EyeOff,
    Filter,
    Power,
    Trash2,
    Printer,
    BadgeDollarSign,
    ClipboardList,
    ClipboardCheck,
    Boxes,
    ChartColumn,
    History,
    UserCog,
    Mail,
    Lock,
    Ruler,
    Tag,
    Wallet,
} from 'lucide';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
);

const chartPalette = ['#00471B', '#148A45', '#C40000', '#E11D2E', '#36A05F', '#9B0000', '#0D6B32', '#F04444', '#30415D', '#053816'];
const chartFills = [
    'rgba(0, 71, 27, 0.16)',
    'rgba(20, 138, 69, 0.14)',
    'rgba(196, 0, 0, 0.12)',
    'rgba(225, 29, 46, 0.12)',
];

const makeChart = (canvas, type, payload, stacked = false) => {
    if (!canvas || !payload?.labels) {
        return;
    }

    const labels = payload.labels;
    const rawDatasets = payload.datasets || [];
    const datasets = rawDatasets.map((dataset, index) => {
        const color = chartPalette[index % chartPalette.length];
        const perBarColors = labels.map((_, i) => chartPalette[i % chartPalette.length]);
        const isSingleBarSeries = type === 'bar' && rawDatasets.length === 1;

        return {
            ...dataset,
            backgroundColor: type === 'line'
                ? chartFills[index % chartFills.length]
                : (type === 'doughnut' || isSingleBarSeries ? perBarColors : color),
            borderColor: type === 'line' ? color : (type === 'doughnut' ? '#ffffff' : color),
            borderWidth: type === 'line' ? 3 : (type === 'doughnut' ? 3 : 0),
            borderRadius: type === 'bar' ? 10 : 0,
            pointBackgroundColor: type === 'line' ? color : undefined,
            pointBorderColor: type === 'line' ? '#ffffff' : undefined,
            pointBorderWidth: type === 'line' ? 2 : undefined,
            pointRadius: type === 'line' ? 4 : undefined,
            pointHoverRadius: type === 'line' ? 6 : undefined,
            tension: 0.4,
            fill: type === 'line',
            maxBarThickness: 44,
            cutout: type === 'doughnut' ? '68%' : undefined,
        };
    });

    return new Chart(canvas, {
        type,
        data: {
            labels,
            datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: type === 'doughnut' || datasets.length > 1,
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: { family: "'Noto Sans Bengali', 'Plus Jakarta Sans'", size: 11 },
                        color: '#475569',
                    },
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleFont: { family: "'Noto Sans Bengali', 'Plus Jakarta Sans'", weight: '700', size: 12 },
                    bodyFont: { family: "'Noto Sans Bengali', 'Plus Jakarta Sans'", size: 12 },
                    padding: 10,
                    cornerRadius: 10,
                },
            },
            scales: type === 'doughnut' ? {} : {
                x: {
                    stacked,
                    grid: { display: false },
                    ticks: { color: '#64748b', font: { family: "'Noto Sans Bengali', 'Plus Jakarta Sans'", size: 11 } },
                    border: { display: false },
                },
                y: {
                    stacked,
                    beginAtZero: true,
                    grid: { color: 'rgba(148, 163, 184, 0.22)' },
                    ticks: { color: '#64748b', font: { family: "'Noto Sans Bengali', 'Plus Jakarta Sans'", size: 11 } },
                    border: { display: false },
                },
            },
        },
    });
};

const icons = {
    LayoutDashboard,
    MapPin,
    Package,
    Warehouse,
    Truck,
    ShoppingCart,
    HardHat,
    Car,
    SlidersHorizontal,
    ArrowLeftRight,
    ArrowLeft,
    ArrowRight,
    Check,
    Layers,
    Image,
    Upload,
    AlignLeft,
    CircleDollarSign,
    FileBarChart,
    CalendarCheck,
    Clock,
    TrendingUp,
    ScrollText,
    Users,
    Settings,
    Bell,
    Menu,
    Search,
    X,
    ChevronDown,
    Inbox,
    LogIn,
    LogOut,
    Info,
    CircleCheck,
    TriangleAlert,
    CircleAlert,
    Construction,
    Plus,
    Pencil,
    Eye,
    EyeOff,
    Filter,
    Power,
    Trash2,
    Printer,
    BadgeDollarSign,
    ClipboardList,
    ClipboardCheck,
    Boxes,
    ChartColumn,
    History,
    UserCog,
    Mail,
    Lock,
    Ruler,
    Tag,
    Wallet,
};

const refreshIcons = () => createIcons({ icons });

const labelStackedTables = (root = document) => {
    root.querySelectorAll('table').forEach((table) => {
        const headers = [...table.querySelectorAll('thead th')].map((header) => header.textContent.trim());
        if (!headers.length) {
            return;
        }

        table.querySelectorAll('tbody tr, tfoot tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (cell.hasAttribute('colspan') || !headers[index]) {
                    return;
                }
                cell.setAttribute('data-label', headers[index]);
            });
        });
    });
};

const csrfMeta = () => document.querySelector('meta[name="csrf-token"]');
const csrfRefreshUrl = () => document.querySelector('meta[name="csrf-refresh-url"]')?.getAttribute('content') || '';

const readCsrfToken = () => csrfMeta()?.getAttribute('content') || '';

const applyCsrfToken = (token) => {
    if (!token) {
        return;
    }
    const meta = csrfMeta();
    if (meta) {
        meta.setAttribute('content', token);
    }
    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });
};

let csrfRefreshPromise = null;

const refreshCsrfToken = async ({ force = false } = {}) => {
    const url = csrfRefreshUrl();
    if (!url) {
        return readCsrfToken();
    }
    if (csrfRefreshPromise && !force) {
        return csrfRefreshPromise;
    }

    csrfRefreshPromise = fetch(url, {
        method: 'GET',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        cache: 'no-store',
    })
        .then(async (response) => {
            if (!response.ok) {
                throw new Error('csrf_refresh_failed');
            }
            const data = await response.json();
            applyCsrfToken(data.token || '');
            return data.token || readCsrfToken();
        })
        .catch(() => readCsrfToken())
        .finally(() => {
            csrfRefreshPromise = null;
        });

    return csrfRefreshPromise;
};

document.addEventListener('DOMContentLoaded', () => {
    refreshIcons();
    labelStackedTables();

    // Keep CSRF/session fresh on long chalan/sale forms and back-forward cache restores.
    refreshCsrfToken();
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            refreshCsrfToken({ force: true });
        }
    }, 10 * 60 * 1000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refreshCsrfToken({ force: true });
        }
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            refreshCsrfToken({ force: true });
        }
    });
    document.addEventListener('focusin', (event) => {
        if (event.target instanceof HTMLInputElement
            || event.target instanceof HTMLSelectElement
            || event.target instanceof HTMLTextAreaElement) {
            applyCsrfToken(readCsrfToken());
        }
    });
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') {
            return;
        }
        if (form.dataset.csrfReady === '1') {
            delete form.dataset.csrfReady;
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        refreshCsrfToken({ force: true }).finally(() => {
            applyCsrfToken(readCsrfToken());
            form.dataset.csrfReady = '1';
            if (typeof form.requestSubmit === 'function') {
                const submitter = event.submitter instanceof HTMLElement ? event.submitter : undefined;
                try {
                    form.requestSubmit(submitter);
                } catch {
                    form.requestSubmit();
                }
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }, true);

    const sanitizeMobileInput = (input) => {
        const digits = String(input.value || '').replace(/\D+/g, '').slice(0, 11);
        if (input.value !== digits) {
            input.value = digits;
        }
    };

    document.querySelectorAll('[data-mobile-input]').forEach((input) => {
        sanitizeMobileInput(input);
        input.addEventListener('input', () => sanitizeMobileInput(input));
        input.addEventListener('blur', () => sanitizeMobileInput(input));
        input.setAttribute('spellcheck', 'false');
    });

    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const toggleBtn = document.getElementById('sidebar-toggle');
    const closeBtn = document.getElementById('sidebar-close');

    const isDesktop = () => window.matchMedia('(min-width: 1280px)').matches;

    const setSidebarOpen = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        toggleBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggleBtn?.setAttribute('aria-label', open
            ? (window.tcbLabels?.closeSidebar || 'Close sidebar')
            : (window.tcbLabels?.openSidebar || 'Open sidebar'));

        if (!isDesktop()) {
            document.body.classList.toggle('overflow-hidden', open);
        } else {
            document.body.classList.remove('overflow-hidden');
        }
    };

    const openSidebar = () => setSidebarOpen(true);
    const closeSidebar = () => setSidebarOpen(false);
    const toggleSidebar = () => setSidebarOpen(!document.body.classList.contains('sidebar-open'));

    // Wide desktop starts open; phones/tablets start closed (overlay drawer).
    if (window.innerWidth >= 1280) {
        setSidebarOpen(true);
    } else {
        setSidebarOpen(false);
    }

    toggleBtn?.addEventListener('click', toggleSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    // Close drawer after picking a page on phones/tablets.
    sidebar?.querySelectorAll('a.sidebar-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (!isDesktop()) {
                closeSidebar();
            }
        });
    });

    document.querySelectorAll('[data-mobile-more]').forEach((button) => {
        button.addEventListener('click', () => openSidebar());
    });

    const sidebarAccordion = document.querySelector('[data-sidebar-accordion]');
    if (sidebarAccordion) {
        const storageKey = 'tcb.sidebar.openSection';
        const sections = Array.from(sidebarAccordion.querySelectorAll('[data-sidebar-section]'));

        const setSectionOpen = (section, open) => {
            const toggle = section.querySelector('[data-sidebar-toggle]');
            const panel = section.querySelector('.sidebar-section-items');

            section.classList.toggle('is-open', open);
            toggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (panel) {
                panel.hidden = !open;
            }
        };

        const persistOpenKey = (key) => {
            try {
                localStorage.setItem(storageKey, key || '');
            } catch {
                // Ignore private-mode / storage failures.
            }
        };

        const openExclusive = (sectionToOpen) => {
            sections.forEach((section) => {
                setSectionOpen(section, section === sectionToOpen);
            });
            persistOpenKey(sectionToOpen?.getAttribute('data-section-key') || '');
        };

        const closeAll = () => {
            sections.forEach((section) => setSectionOpen(section, false));
            persistOpenKey('');
        };

        let rememberedKey = '';
        try {
            // Prefer the new single-key format; migrate old multi-open map if present.
            const raw = localStorage.getItem(storageKey);
            if (raw && !raw.startsWith('{')) {
                rememberedKey = raw;
            } else {
                const legacy = JSON.parse(localStorage.getItem('tcb.sidebar.sections') || '{}') || {};
                rememberedKey = Object.keys(legacy).find((key) => legacy[key]) || '';
                localStorage.removeItem('tcb.sidebar.sections');
            }
        } catch {
            rememberedKey = '';
        }

        const activeSection = sections.find((section) => section.querySelector('.nav-active-dark'));
        const rememberedSection = rememberedKey
            ? sections.find((section) => section.getAttribute('data-section-key') === rememberedKey)
            : null;

        if (activeSection) {
            openExclusive(activeSection);
        } else if (rememberedSection) {
            openExclusive(rememberedSection);
        } else {
            closeAll();
        }

        sections.forEach((section) => {
            section.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
                if (section.classList.contains('is-open')) {
                    closeAll();
                    return;
                }

                openExclusive(section);
            });
        });
    }

    let wasDesktop = isDesktop();
    window.addEventListener('resize', () => {
        const desktop = isDesktop();
        if (desktop && !wasDesktop) {
            setSidebarOpen(true);
        } else if (!desktop && wasDesktop) {
            setSidebarOpen(false);
        }
        wasDesktop = desktop;
    });

    document.querySelectorAll('[data-live-clock]').forEach((wrap) => {
        const dateEl = wrap.querySelector('[data-live-date]');
        const timeEl = wrap.querySelector('[data-live-time]');
        const timezone = wrap.getAttribute('data-timezone') || undefined;
        const locale = wrap.getAttribute('data-locale') || undefined;

        const tick = () => {
            const now = new Date();
            const dateParts = {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                timeZone: timezone,
            };
            const timeParts = {
                hour: 'numeric',
                minute: '2-digit',
                second: '2-digit',
                hour12: true,
                timeZone: timezone,
            };

            try {
                if (dateEl) {
                    dateEl.textContent = new Intl.DateTimeFormat(locale, dateParts).format(now);
                }
                if (timeEl) {
                    timeEl.textContent = new Intl.DateTimeFormat(locale, timeParts).format(now);
                }
            } catch {
                if (dateEl) {
                    dateEl.textContent = now.toLocaleDateString();
                }
                if (timeEl) {
                    timeEl.textContent = now.toLocaleTimeString(undefined, { hour12: true });
                }
            }
        };

        tick();
        window.setInterval(tick, 1000);
    });

    const markAlertsRead = (root) => {
        if (!root || root.dataset.alertsMarked === '1') {
            return;
        }

        const url = root.getAttribute('data-alerts-read-url');
        if (!url) {
            return;
        }

        root.dataset.alertsMarked = '1';
        const badge = root.querySelector('[data-alerts-badge]');
        if (badge) {
            badge.hidden = true;
            badge.classList.add('is-empty', 'hidden');
            badge.textContent = '0';
        }

        refreshCsrfToken().then((token) => fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': token || readCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })).catch(() => {
            root.dataset.alertsMarked = '0';
        });
    };

    document.querySelectorAll('[data-dash-date-form]').forEach((form) => {
        const input = form.querySelector('[data-dash-date-input]');
        input?.addEventListener('change', () => {
            if (input.value) {
                form.submit();
            }
        });
    });

    document.querySelectorAll('[data-alerts-root]').forEach((root) => {
        root.querySelectorAll('[data-alerts-open]').forEach((el) => {
            el.addEventListener('click', () => markAlertsRead(root));
        });
    });

    document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
        const menuId = toggle.getAttribute('data-dropdown-toggle');
        const menu = document.getElementById(menuId);

        if (!menu) {
            return;
        }

        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = menu.classList.contains('hidden');

            document.querySelectorAll('[data-dropdown-menu]').forEach((other) => {
                other.classList.add('hidden');
            });
            document.querySelectorAll('[data-dropdown-toggle]').forEach((otherToggle) => {
                otherToggle.setAttribute('aria-expanded', 'false');
            });

            if (isHidden) {
                menu.classList.remove('hidden');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            menu.classList.add('hidden');
        });
        document.querySelectorAll('[data-dropdown-toggle]').forEach((toggle) => {
            toggle.setAttribute('aria-expanded', 'false');
        });
    });

    // Suggest a vehicle's default driver without forcing it (shipment stores both independently).
    document.querySelectorAll('[data-vehicle-select][data-suggest-default-driver]').forEach((vehicleSelect) => {
        vehicleSelect.addEventListener('change', () => {
            const selected = vehicleSelect.selectedOptions[0];
            const defaultDriverId = selected?.getAttribute('data-default-driver-id');
            const form = vehicleSelect.closest('form');
            const driverSelect = form?.querySelector('[data-driver-select]');
            const typeDisplay = form?.querySelector('[data-vehicle-type-display]');

            if (typeDisplay) {
                typeDisplay.value = selected?.getAttribute('data-type') || '';
            }

            if (!driverSelect || !defaultDriverId) {
                return;
            }

            if (!driverSelect.value) {
                driverSelect.value = defaultDriverId;
                driverSelect.dispatchEvent(new Event('change'));
            }
        });
    });

    document.querySelectorAll('[data-driver-select]').forEach((driverSelect) => {
        driverSelect.addEventListener('change', () => {
            const selected = driverSelect.selectedOptions[0];
            const form = driverSelect.closest('form');
            const phoneDisplay = form?.querySelector('[data-driver-phone-display]');

            if (phoneDisplay) {
                phoneDisplay.value = selected?.getAttribute('data-phone') || '';
            }
        });
    });

    document.querySelectorAll('[data-shipment-form]').forEach((root) => {
        const productRows = root.querySelector('[data-product-rows]');
        const workerRows = root.querySelector('[data-worker-rows]');
        const expenseRows = root.querySelector('[data-expense-rows]');
        const productTemplate = root.querySelector('[data-product-row-template]')
            || root.parentElement?.querySelector('[data-product-row-template]')
            || document.querySelector('[data-product-row-template]');
        const workerTemplate = root.querySelector('[data-worker-row-template]')
            || root.parentElement?.querySelector('[data-worker-row-template]')
            || document.querySelector('[data-worker-row-template]');
        const expenseTemplate = root.querySelector('[data-expense-row-template]')
            || root.parentElement?.querySelector('[data-expense-row-template]')
            || document.querySelector('[data-expense-row-template]');

        const reindex = (container, rowSelector, prefix) => {
            container.querySelectorAll(rowSelector).forEach((row, index) => {
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(new RegExp(`^${prefix}\\[\\d+\\]`), `${prefix}[${index}]`);
                });

                const rowIndex = row.querySelector('.receive-row-index');
                if (rowIndex) {
                    rowIndex.textContent = String(index + 1);
                }
            });
        };

        const packQtyLabelTemplate = root.getAttribute('data-pack-qty-label')
            || ':pack';

        const packMetaFromOption = (productOption) => {
            const pieces = Math.max(1, parseInt(productOption?.getAttribute('data-pieces-per-carton') || '1', 10) || 1);
            const perPiece = Math.max(0.001, parseFloat(productOption?.getAttribute('data-base-qty-per-piece') || '1') || 1);

            return {
                pieces,
                perPiece,
                factor: pieces * perPiece,
                packName: productOption?.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack',
                pieceName: productOption?.getAttribute('data-piece-name') || window.tcbLabels?.piece || 'Piece',
                unit: productOption?.getAttribute('data-unit') || '',
            };
        };

        const formatCount = (value) => {
            if (!Number.isFinite(value)) {
                return '—';
            }

            return Number.isInteger(value)
                ? String(value)
                : value.toFixed(3).replace(/\.?0+$/, '');
        };

        const formatPlainQty = (value) => {
            if (!Number.isFinite(value)) {
                return '';
            }
            if (Number.isInteger(value)) {
                return String(value);
            }
            return String(Number(value.toFixed(3)));
        };

        const syncReceiveQty = (row) => {
            const select = row.querySelector('[data-product-select]');
            const selected = select?.selectedOptions?.[0];
            const entryInput = row.querySelector('[data-receive-entry-qty]');
            const portionInput = row.querySelector('[data-receive-portion-qty]');
            const portionLabel = row.querySelector('[data-receive-portion-label]');
            const baseInput = row.querySelector('[data-receive-base-qty]');
            const expectedInput = row.querySelector('[data-expected-qty]');
            const equation = row.querySelector('[data-receive-result-breakdown]');
            const packQty = row.querySelector('[data-receive-pack-qty]');
            const packLabel = row.querySelector('[data-receive-pack-label]');
            const pieceMetric = row.querySelector('[data-receive-metric="piece"]');
            const pieceQty = row.querySelector('[data-receive-piece-qty]');
            const pieceLabel = row.querySelector('[data-receive-piece-label]');
            const baseDisplay = row.querySelector('[data-receive-base-display]');
            const unitLabel = row.querySelector('[data-receive-unit-label]');
            const meta = packMetaFromOption(selected);
            const rawPack = parseFloat(entryInput?.value || '0');
            const entryQty = Math.max(0, Math.round(Number.isFinite(rawPack) ? rawPack : 0));
            const portionQty = Math.max(0, parseFloat(portionInput?.value || '0') || 0);
            const hasQty = Boolean(selected) && (entryQty > 0 || portionQty > 0);
            const base = hasQty ? (entryQty * meta.factor) + portionQty : 0;
            const value = hasQty ? formatPlainQty(base) : '';

            if (portionLabel) {
                portionLabel.textContent = meta.unit
                    ? `${window.tcbLabels?.portion || 'Portion'} (${meta.unit})`
                    : (window.tcbLabels?.portion || 'Portion');
            }

            if (baseInput) baseInput.value = value;
            if (expectedInput) expectedInput.value = value;

            if (packQty) packQty.textContent = hasQty && entryQty > 0 ? formatCount(entryQty) : '—';
            if (packLabel) packLabel.textContent = hasQty ? meta.packName : (window.tcbLabels?.pack || 'Pack');
            if (baseDisplay) baseDisplay.textContent = hasQty ? formatPlainQty(base) : '—';
            if (unitLabel) unitLabel.textContent = hasQty ? (meta.unit || window.tcbLabels?.base || 'Base') : (window.tcbLabels?.base || 'Base');

            if (pieceMetric) {
                const showPieces = hasQty && meta.pieces > 1 && entryQty > 0;
                pieceMetric.classList.toggle('is-hidden', !showPieces);
                if (pieceQty) {
                    pieceQty.textContent = showPieces ? formatCount(entryQty * meta.pieces) : '—';
                }
                if (pieceLabel) {
                    pieceLabel.textContent = hasQty ? meta.pieceName : (window.tcbLabels?.piece || 'Piece');
                }
            }

            if (equation) {
                if (!hasQty) {
                    equation.textContent = '';
                } else {
                    const parts = [];
                    if (entryQty > 0) {
                        parts.push(`${formatCount(entryQty)} ${meta.packName}`);
                    }
                    if (portionQty > 0) {
                        parts.push(`${formatPlainQty(portionQty)} ${meta.unit}`);
                    }
                    equation.textContent = `${parts.join(' + ')} → ${formatPlainQty(base)} ${meta.unit}`.trim();
                }
            }
        };

        const bindProductRow = (row) => {
            const select = row.querySelector('[data-product-select]');
            const unitCost = row.querySelector('[data-unit-cost]');
            const packSummary = row.querySelector('[data-pack-summary-display]');
            const packQtyLabel = row.querySelector('[data-pack-qty-label]');
            const entryInput = row.querySelector('[data-receive-entry-qty]');
            const portionInput = row.querySelector('[data-receive-portion-qty]');

            const refresh = () => {
                const selected = select?.selectedOptions?.[0];
                const packName = selected?.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack';
                const tracksExpiry = selected?.getAttribute('data-tracks-expiry') === '1';
                const expiryField = row.querySelector('[data-expiry-field]');
                const expiryInput = row.querySelector('[data-expiry-input]');

                if (unitCost) {
                    unitCost.value = selected?.getAttribute('data-cost') || '';
                }
                if (packSummary) {
                    packSummary.textContent = selected?.getAttribute('data-pack-summary')
                        || window.tcbLabels?.selectProduct || 'Select a product';
                }
                if (packQtyLabel) {
                    packQtyLabel.innerHTML = `${packQtyLabelTemplate.replaceAll(':pack', packName)} <span class="text-red-500">*</span>`;
                }
                if (expiryField) {
                    expiryField.style.display = tracksExpiry ? '' : 'none';
                }
                if (expiryInput) {
                    expiryInput.required = tracksExpiry;
                    if (! tracksExpiry) {
                        expiryInput.value = '';
                    }
                }
                syncReceiveQty(row);
            };

            select?.addEventListener('change', refresh);
            entryInput?.addEventListener('input', () => {
                if (entryInput.value !== '' && /[.,]/.test(entryInput.value)) {
                    const n = parseFloat(entryInput.value);
                    entryInput.value = Number.isFinite(n) ? String(Math.max(0, Math.floor(n))) : '';
                }
                syncReceiveQty(row);
            });
            portionInput?.addEventListener('input', () => syncReceiveQty(row));
            refresh();
        };

        productRows?.querySelectorAll('[data-product-row]').forEach(bindProductRow);

        root.closest('form')?.addEventListener('submit', () => {
            productRows?.querySelectorAll('[data-product-row]').forEach((row) => syncReceiveQty(row));
        });

        root.querySelector('[data-add-product-row]')?.addEventListener('click', () => {
            if (!productRows || !productTemplate) {
                return;
            }

            const index = productRows.querySelectorAll('[data-product-row]').length;
            const html = productTemplate.innerHTML.replaceAll('__INDEX__', String(index));
            productRows.insertAdjacentHTML('beforeend', html);
            const row = productRows.lastElementChild;
            if (row) {
                const rowIndex = row.querySelector('.receive-row-index');
                if (rowIndex) {
                    rowIndex.textContent = String(index + 1);
                }
                bindProductRow(row);
                window.refreshLucideIcons?.();
            }
        });

        root.querySelector('[data-add-worker-row]')?.addEventListener('click', () => {
            if (!workerRows || !workerTemplate) {
                return;
            }

            const index = workerRows.querySelectorAll('[data-worker-row]').length;
            const html = workerTemplate.innerHTML.replaceAll('__INDEX__', String(index));
            workerRows.insertAdjacentHTML('beforeend', html);
            const row = workerRows.lastElementChild;
            if (row) {
                window.refreshLucideIcons?.();
            }
        });

        root.querySelector('[data-add-expense-row]')?.addEventListener('click', () => {
            if (!expenseRows || !expenseTemplate) {
                return;
            }

            const index = expenseRows.querySelectorAll('[data-expense-row]').length;
            const html = expenseTemplate.innerHTML.replaceAll('__INDEX__', String(index));
            expenseRows.insertAdjacentHTML('beforeend', html);
            window.refreshLucideIcons?.();
        });

        productRows?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-product-row]');
            if (!button || !productRows) {
                return;
            }

            const rows = productRows.querySelectorAll('[data-product-row]');
            if (rows.length <= 1) {
                return;
            }

            button.closest('[data-product-row]')?.remove();
            reindex(productRows, '[data-product-row]', 'items');
        });

        workerRows?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-worker-row]');
            if (!button || !workerRows) {
                return;
            }

            button.closest('[data-worker-row]')?.remove();
            reindex(workerRows, '[data-worker-row]', 'workers');
        });

        expenseRows?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-expense-row]');
            if (!button || !expenseRows) {
                return;
            }

            const rows = expenseRows.querySelectorAll('[data-expense-row]');
            if (rows.length <= 1) {
                const only = rows[0];
                only?.querySelectorAll('input').forEach((input) => {
                    input.value = '';
                });
                return;
            }

            button.closest('[data-expense-row]')?.remove();
            reindex(expenseRows, '[data-expense-row]', 'expenses');
        });
    });

    document.querySelectorAll('[data-attendance-form]').forEach((form) => {
        const reindexEntries = () => {
            let index = 0;
            form.querySelectorAll('[data-worker-card]').forEach((card) => {
                const toggle = card.querySelector('[data-worker-toggle]');
                const fields = card.querySelector('[data-worker-fields]');
                if (!toggle || !fields) {
                    return;
                }

                const enabled = toggle.checked && !toggle.disabled;
                fields.classList.toggle('hidden', !enabled);

                fields.querySelectorAll('[data-field]').forEach((input) => {
                    const field = input.getAttribute('data-field');
                    input.disabled = !enabled;
                    if (!enabled) {
                        input.removeAttribute('name');
                        return;
                    }

                    input.name = `entries[${index}][${field}]`;
                    if (field === 'worker_id') {
                        input.value = toggle.value;
                    }
                });

                if (enabled) {
                    index += 1;
                }
            });
        };

        form.querySelectorAll('[data-worker-toggle]').forEach((toggle) => {
            toggle.addEventListener('change', () => {
                const card = toggle.closest('[data-worker-card]');
                const wage = toggle.getAttribute('data-wage');
                const type = toggle.getAttribute('data-type');
                const responsibility = card?.querySelector('[data-field="responsibility"]');
                const wageInput = card?.querySelector('[data-field="wage_amount"]');

                if (toggle.checked) {
                    if (wageInput && !wageInput.value && wage) {
                        wageInput.value = wage;
                    }
                    if (responsibility && !responsibility.value && type) {
                        responsibility.value = type;
                    }
                }

                reindexEntries();
            });
        });

        form.querySelector('[data-select-all]')?.addEventListener('click', () => {
            form.querySelectorAll('[data-worker-toggle]:not(:disabled)').forEach((toggle) => {
                toggle.checked = true;
                toggle.dispatchEvent(new Event('change'));
            });
        });

        form.querySelector('[data-clear-all]')?.addEventListener('click', () => {
            form.querySelectorAll('[data-worker-toggle]').forEach((toggle) => {
                toggle.checked = false;
                toggle.dispatchEvent(new Event('change'));
            });
        });

        form.addEventListener('submit', (event) => {
            reindexEntries();
            const selected = form.querySelectorAll('[data-worker-toggle]:checked:not(:disabled)').length;
            if (selected === 0) {
                event.preventDefault();
                alert('Select at least one worker.');
            }
        });
    });

    document.querySelectorAll('[data-sale-form]').forEach((form) => {
        const lines = form.querySelector('[data-sale-lines]');
        const grandTotal = form.querySelector('[data-sale-grand-total]');
        let measureMap = { kg: [], l: [], other: [] };
        try {
            measureMap = JSON.parse(form.getAttribute('data-measure-map') || '{}');
        } catch {
            measureMap = { kg: [], l: [], other: [] };
        }

        const unitFamily = (unit) => {
            const value = String(unit || '').toLowerCase().trim();
            if (['kg', 'kilogram', 'kilograms'].includes(value)) return 'kg';
            if (['l', 'lt', 'ltr', 'liter', 'litre', 'liters', 'litres'].includes(value)) return 'l';
            return 'other';
        };

        const optionsForUnit = (unit) => {
            const family = unitFamily(unit);
            if (family === 'other') {
                const key = String(unit || 'unit').toLowerCase() || 'unit';
                return [{ key, label: unit || 'unit', factor: 1 }];
            }
            return (measureMap[family] || []).map((option) => ({ ...option }));
        };

        const trimQty = (value) => String(Number(Number(value).toFixed(3)));

        const formatPlain = (value) => {
            if (!Number.isFinite(value)) {
                return '';
            }
            if (Number.isInteger(value)) {
                return String(value);
            }
            return String(Number(value.toFixed(3)));
        };

        const isWholeCountMeasure = (key) => ['ctn', 'carton', 'piece', 'pc', 'pcs'].includes(String(key || '').toLowerCase());

        const optionsForProduct = (productOption) => {
            const unit = productOption?.getAttribute('data-unit') || '';
            const options = optionsForUnit(unit);
            const pieces = Math.max(1, parseInt(productOption?.getAttribute('data-pieces-per-carton') || '1', 10) || 1);
            const perPiece = Math.max(0.001, parseFloat(productOption?.getAttribute('data-base-qty-per-piece') || '1') || 1);
            const packName = (productOption?.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack').trim() || (window.tcbLabels?.pack || 'Pack');
            const pieceName = (productOption?.getAttribute('data-piece-name') || window.tcbLabels?.piece || 'Piece').trim() || (window.tcbLabels?.piece || 'Piece');
            const packFactor = pieces * perPiece;
            const hasInnerPieces = pieces > 1;
            const hasPackSize = Math.abs(packFactor - 1) > 0.0005
                || !['piece', 'pc', 'পিস'].includes(packName.toLowerCase());

            const packOptions = [];
            if (hasInnerPieces) {
                // Carton with bottles/packets: sell by bottle/packet, not whole carton.
                const qtyLabel = trimQty(perPiece);
                packOptions.push({
                    key: 'piece',
                    label: `${pieceName} (${qtyLabel} ${unit || 'unit'})`,
                    factor: perPiece,
                });
            } else if (hasPackSize) {
                packOptions.push({
                    key: 'ctn',
                    label: `${packName} (${trimQty(packFactor)} ${unit || 'unit'})`,
                    factor: packFactor,
                });
            }

            return [...packOptions, ...options];
        };

        const syncMeasureUi = (row) => {
            const measureSelect = row.querySelector('[data-sale-measure]');
            const entryInput = row.querySelector('[data-sale-entry-qty]');
            const portionWrap = row.querySelector('[data-sale-portion-wrap]');
            const portionInput = row.querySelector('[data-sale-portion-qty]');
            const portionLabel = row.querySelector('[data-sale-portion-label]');
            const portionMeta = row.querySelector('[data-sale-portion-meta]');
            const qtyLabel = row.querySelector('[data-sale-qty-label]');
            const productOption = row.querySelector('[data-sale-product]')?.selectedOptions?.[0];
            const measure = measureSelect?.value || '';
            const unit = productOption?.getAttribute('data-unit') || '';
            const packName = productOption?.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack';
            const pieceName = productOption?.getAttribute('data-piece-name') || window.tcbLabels?.piece || 'Piece';
            const whole = isWholeCountMeasure(measure);

            if (entryInput) {
                entryInput.step = whole ? '1' : '0.001';
                entryInput.min = whole ? '0' : '0.001';
                entryInput.inputMode = whole ? 'numeric' : 'decimal';
                entryInput.required = !whole;
                if (whole && entryInput.value !== '' && entryInput.value != null) {
                    const rounded = Math.max(0, Math.round(parseFloat(entryInput.value) || 0));
                    entryInput.value = String(rounded);
                }
            }

            if (qtyLabel) {
                if (measure === 'ctn') {
                    qtyLabel.textContent = packName;
                } else if (measure === 'piece') {
                    qtyLabel.textContent = pieceName;
                } else {
                    qtyLabel.textContent = window.tcbLabels?.qty || 'Qty';
                }
            }

            if (portionWrap) {
                portionWrap.hidden = !whole;
            }
            if (!whole && portionInput) {
                portionInput.value = '';
            }
            if (portionLabel) {
                portionLabel.textContent = unit
                    ? `${window.tcbLabels?.portion || 'Portion'} (${unit})`
                    : (window.tcbLabels?.portion || 'Portion');
            }
            if (portionMeta) {
                portionMeta.textContent = window.tcbLabels?.optionalLeftover || 'Optional leftover';
            }
        };

        const syncBaseQty = (row) => {
            const entryInput = row.querySelector('[data-sale-entry-qty]');
            const portionInput = row.querySelector('[data-sale-portion-qty]');
            const measureSelect = row.querySelector('[data-sale-measure]');
            const baseInput = row.querySelector('[data-sale-qty]');
            const selected = measureSelect?.selectedOptions?.[0];
            const measure = measureSelect?.value || '';
            const factor = parseFloat(selected?.getAttribute('data-factor') || '1');
            const whole = isWholeCountMeasure(measure);
            const rawEntry = parseFloat(entryInput?.value || '0');
            const entryQty = whole
                ? Math.max(0, Math.round(Number.isFinite(rawEntry) ? rawEntry : 0))
                : (Number.isFinite(rawEntry) ? rawEntry : 0);
            const portionQty = whole
                ? Math.max(0, parseFloat(portionInput?.value || '0') || 0)
                : 0;
            if (!baseInput) return;
            const safeFactor = Number.isFinite(factor) ? factor : 1;
            const base = (entryQty * safeFactor) + portionQty;
            baseInput.value = base > 0 ? formatPlain(base) : '';
        };

        const lineAmount = (row) => {
            const measure = row.querySelector('[data-sale-measure]')?.value || '';
            const selected = row.querySelector('[data-sale-measure]')?.selectedOptions?.[0];
            const factor = parseFloat(selected?.getAttribute('data-factor') || '1') || 1;
            const price = parseFloat(row.querySelector('[data-sale-price]')?.value || '0') || 0;
            const rawEntry = parseFloat(row.querySelector('[data-sale-entry-qty]')?.value || '0');
            const whole = isWholeCountMeasure(measure);
            const entryQty = whole
                ? Math.max(0, Math.round(Number.isFinite(rawEntry) ? rawEntry : 0))
                : (Number.isFinite(rawEntry) ? rawEntry : 0);
            const portionQty = whole
                ? Math.max(0, parseFloat(row.querySelector('[data-sale-portion-qty]')?.value || '0') || 0)
                : 0;
            const perBase = factor > 0 ? (price / factor) : price;

            return (entryQty * price) + (portionQty * perBase);
        };

        const fillMeasures = (row, productOption = null, preferredKey = null) => {
            const measureSelect = row.querySelector('[data-sale-measure]');
            if (!measureSelect) return;
            const options = productOption
                ? optionsForProduct(productOption)
                : optionsForUnit('');
            // false = force first option (bottle/packet/bosta preferred over kg/L)
            const forceFirst = preferredKey === false;
            const current = forceFirst ? null : (preferredKey || measureSelect.value);
            measureSelect.innerHTML = '';
            options.forEach((option) => {
                const el = document.createElement('option');
                el.value = option.key;
                el.textContent = option.label;
                el.setAttribute('data-factor', String(option.factor));
                measureSelect.appendChild(el);
            });
            if (current && options.some((option) => option.key === current)) {
                measureSelect.value = current;
            } else if (options[0]) {
                measureSelect.value = options[0].key;
            }
            syncMeasureUi(row);
        };

        const recalc = () => {
            let total = 0;
            lines?.querySelectorAll('[data-sale-line]').forEach((row) => {
                syncMeasureUi(row);
                syncBaseQty(row);
                const lineTotal = lineAmount(row);
                const display = row.querySelector('[data-sale-line-total]');
                if (display) {
                    display.value = lineTotal.toFixed(2);
                }
                total += lineTotal;
            });
            if (grandTotal) {
                grandTotal.textContent = total.toFixed(2);
            }
        };

        const priceUrl = form.getAttribute('data-price-url');
        const locationField = () => form.querySelector('[name="location_id"]');

        const applyPriceForMeasure = (row) => {
            const select = row.querySelector('[data-sale-product]');
            const selected = select?.selectedOptions?.[0];
            const measureSelect = row.querySelector('[data-sale-measure]');
            const priceInput = row.querySelector('[data-sale-price]');
            const priceHint = row.querySelector('[data-sale-price-hint]');
            if (!selected?.value || !priceInput) return;

            const measure = measureSelect?.value || '';
            const packName = selected.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack';
            const pieceName = selected.getAttribute('data-piece-name') || window.tcbLabels?.piece || 'Piece';
            const unit = selected.getAttribute('data-unit') || '';
            const basePrice = selected.getAttribute('data-price') || '';
            const packPrice = selected.getAttribute('data-pack-price') || '';
            const piecePrice = selected.getAttribute('data-piece-price') || '';

            if (measure === 'ctn' && packPrice) {
                priceInput.value = packPrice;
                if (priceHint) priceHint.textContent = `${window.tcbLabels?.perPack || 'Per'} ${packName}`;
            } else if (measure === 'piece' && piecePrice) {
                priceInput.value = piecePrice;
                if (priceHint) priceHint.textContent = `${window.tcbLabels?.perPack || 'Per'} ${pieceName}`;
            } else if (basePrice) {
                priceInput.value = basePrice;
                if (priceHint) priceHint.textContent = unit
                    ? `${window.tcbLabels?.perPack || 'Per'} ${unit}`
                    : (window.tcbLabels?.perStockUnit || 'Per stock unit');
            }
        };

        const resolveListedPrice = async (selected) => {
            let listed = selected?.getAttribute('data-price') || '';
            const locationId = locationField()?.value;
            if (!priceUrl || !locationId || !selected?.value) {
                return listed;
            }

            try {
                const url = new URL(priceUrl, window.location.origin);
                url.searchParams.set('location_id', locationId);
                url.searchParams.set('product_id', selected.value);
                const response = await fetch(url.toString(), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (response.ok) {
                    const data = await response.json();
                    if (data.selling_price) {
                        listed = data.selling_price;
                        selected.setAttribute('data-price', listed);
                    }
                    if (data.pack_selling_price) {
                        selected.setAttribute('data-pack-price', data.pack_selling_price);
                    }
                    if (data.piece_selling_price) {
                        selected.setAttribute('data-piece-price', data.piece_selling_price);
                    }
                }
            } catch {
                // Keep the catalog or location price already on the option.
            }

            return listed;
        };

        const stockError = (row, message = '') => {
            const el = row.querySelector('[data-sale-stock-error]');
            if (!el) {
                return;
            }
            if (message) {
                el.hidden = false;
                el.textContent = message;
            } else {
                el.hidden = true;
                el.textContent = '';
            }
        };

        const availableStock = (row) => {
            const selected = row.querySelector('[data-sale-product]')?.selectedOptions?.[0];
            const qty = parseFloat(selected?.getAttribute('data-stock') || '0');
            return Number.isFinite(qty) ? qty : 0;
        };

        const validateRowStock = (row) => {
            const stock = availableStock(row);
            const productId = row.querySelector('[data-sale-product]')?.value;
            if (!productId) {
                stockError(row);
                return true;
            }
            if (stock <= 0) {
                stockError(row, window.tcbLabels?.outOfStock || 'Out of stock');
                return false;
            }
            syncBaseQty(row);
            const needed = parseFloat(row.querySelector('[data-sale-qty]')?.value || '0');
            if (Number.isFinite(needed) && needed > stock) {
                stockError(row, window.tcbLabels?.insufficientStock || 'Insufficient stock');
                return false;
            }
            stockError(row);
            return true;
        };

        const bindRow = (row) => {
            const onProductChange = async () => {
                const select = row.querySelector('[data-sale-product]');
                const stockInput = row.querySelector('[data-sale-stock]');
                const baseHint = row.querySelector('[data-sale-base-hint]');
                const baseInput = row.querySelector('[data-sale-qty]');
                const portionInput = row.querySelector('[data-sale-portion-qty]');
                const selected = select?.selectedOptions[0];
                const stock = parseFloat(selected?.getAttribute('data-stock') || '0');

                if (selected?.value && (!Number.isFinite(stock) || stock <= 0)) {
                    select.value = '';
                    if (stockInput) stockInput.value = '';
                    stockError(row, window.tcbLabels?.outOfStock || 'Out of stock');
                    fillMeasures(row, null);
                    recalc();
                    return;
                }

                await resolveListedPrice(selected);
                const unit = selected?.getAttribute('data-unit') || '';

                if (stockInput) {
                    stockInput.value = selected?.getAttribute('data-stock-label')
                        || (Number.isFinite(stock) ? formatPlain(stock) : '');
                }
                if (baseHint) {
                    baseHint.textContent = unit || '\u00A0';
                }
                if (baseInput) {
                    baseInput.setAttribute('data-sale-base-unit', unit);
                }
                if (portionInput) {
                    portionInput.value = '';
                }
                fillMeasures(row, selected, false);
                applyPriceForMeasure(row);
                validateRowStock(row);
                recalc();
            };

            row.querySelector('[data-sale-product]')?.addEventListener('change', onProductChange);
            row.querySelector('[data-sale-measure]')?.addEventListener('change', () => {
                syncMeasureUi(row);
                applyPriceForMeasure(row);
                recalc();
                validateRowStock(row);
            });
            const normalizePackQtyInput = () => {
                const measure = row.querySelector('[data-sale-measure]')?.value || '';
                const entryInput = row.querySelector('[data-sale-entry-qty]');
                if (!isWholeCountMeasure(measure) || !entryInput || entryInput.value === '') {
                    return;
                }
                const raw = String(entryInput.value);
                if (/[.,]/.test(raw)) {
                    const n = parseFloat(raw);
                    entryInput.value = Number.isFinite(n) ? String(Math.max(0, Math.floor(n))) : '';
                    return;
                }
                const digits = raw.replace(/[^\d]/g, '');
                if (digits !== raw) {
                    entryInput.value = digits;
                }
            };

            row.querySelector('[data-sale-entry-qty]')?.addEventListener('input', () => {
                normalizePackQtyInput();
                recalc();
                validateRowStock(row);
            });
            row.querySelector('[data-sale-entry-qty]')?.addEventListener('blur', () => {
                normalizePackQtyInput();
                recalc();
            });
            row.querySelector('[data-sale-portion-qty]')?.addEventListener('input', () => {
                recalc();
                validateRowStock(row);
            });
            row.querySelector('[data-sale-price]')?.addEventListener('input', recalc);
        };

        const locationSelect = form.querySelector('select[name="location_id"]');
        locationSelect?.addEventListener('change', () => {
            const url = new URL(window.location.href);
            if (locationSelect.value) {
                url.searchParams.set('location_id', locationSelect.value);
            } else {
                url.searchParams.delete('location_id');
            }
            window.location.assign(url.toString());
        });

        form.addEventListener('submit', (event) => {
            let ok = true;
            lines?.querySelectorAll('[data-sale-line]').forEach((row) => {
                syncBaseQty(row);
                if (!validateRowStock(row)) {
                    ok = false;
                }
            });
            if (!ok) {
                event.preventDefault();
            }
        });

        lines?.querySelectorAll('[data-sale-line]').forEach((row) => {
            bindRow(row);
            const selected = row.querySelector('[data-sale-product]')?.selectedOptions?.[0] || null;
            const preferred = row.querySelector('[data-sale-measure]')?.value || null;
            fillMeasures(row, selected?.value ? selected : null, preferred);
            syncMeasureUi(row);
        });
        recalc();

        form.querySelector('[data-add-sale-line]')?.addEventListener('click', () => {
            if (!lines) {
                return;
            }

            const first = lines.querySelector('[data-sale-line]');
            if (!first) {
                return;
            }

            const index = lines.querySelectorAll('[data-sale-line]').length;
            const clone = first.cloneNode(true);
            clone.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/items\[\d+]/, `items[${index}]`);
                if (input.matches('[data-sale-price], [data-sale-product], [data-sale-measure]')) {
                    input.value = '';
                }
                if (input.matches('[data-sale-entry-qty]') || input.name.includes('[entry_qty]')) {
                    input.value = '1';
                }
                if (input.matches('[data-sale-portion-qty]') || input.name.includes('[entry_portion_qty]')) {
                    input.value = '';
                }
                if (input.matches('[data-sale-qty]') || (input.name.includes('[quantity]') && !input.name.includes('entry'))) {
                    input.value = '';
                }
            });
            const stock = clone.querySelector('[data-sale-stock]');
            const lineTotal = clone.querySelector('[data-sale-line-total]');
            const baseHint = clone.querySelector('[data-sale-base-hint]');
            const portionWrap = clone.querySelector('[data-sale-portion-wrap]');
            if (stock) stock.value = '';
            if (lineTotal) lineTotal.value = '';
            if (baseHint) baseHint.textContent = '\u00A0';
            if (portionWrap) portionWrap.hidden = true;
            fillMeasures(clone, null);
            bindRow(clone);
            lines.appendChild(clone);
            window.refreshLucideIcons?.();
            recalc();
        });

        lines?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-sale-line]');
            if (!button || !lines) {
                return;
            }
            if (lines.querySelectorAll('[data-sale-line]').length <= 1) {
                return;
            }
            button.closest('[data-sale-line]')?.remove();
            lines.querySelectorAll('[data-sale-line]').forEach((row, index) => {
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/items\[\d+]/, `items[${index}]`);
                });
            });

            recalc();
        });
    });

    document.querySelectorAll('[data-inventory-lines]').forEach((form) => {
        const lines = form.querySelector('[data-lines]');
        const template = document.getElementById('inventory-line-template')
            || document.getElementById('inventory-adjust-line-template');
        const expenseTotal = form.querySelector('[data-expense-total]');

        const formatPlainQty = (value) => {
            if (!Number.isFinite(value)) {
                return '';
            }
            if (Number.isInteger(value)) {
                return String(value);
            }
            return String(Number(value.toFixed(3)));
        };

        const syncOpeningExpiry = (row) => {
            const select = row.querySelector('[data-opening-product]');
            if (!select) {
                return;
            }
            const tracksExpiry = select.selectedOptions?.[0]?.getAttribute('data-tracks-expiry') === '1';
            const expiryWrap = row.querySelector('[data-opening-expiry]');
            const expiryInput = row.querySelector('[data-opening-expiry-input]');
            if (expiryWrap) {
                expiryWrap.style.display = tracksExpiry ? '' : 'none';
            }
            if (expiryInput) {
                expiryInput.required = tracksExpiry;
                if (! tracksExpiry) {
                    expiryInput.value = '';
                }
            }
        };

        const syncInventoryPackQty = (row) => {
            const select = row.querySelector('[data-inventory-product]');
            if (!select) {
                return;
            }
            const selected = select.selectedOptions?.[0];
            const entryInput = row.querySelector('[data-inventory-entry-qty]');
            const portionInput = row.querySelector('[data-inventory-portion-qty]');
            const baseInput = row.querySelector('[data-inventory-base-qty]');
            const packLabel = row.querySelector('[data-inventory-pack-label]');
            const portionLabel = row.querySelector('[data-inventory-portion-label]');
            const packHint = row.querySelector('[data-inventory-pack-hint]');
            const unitHint = row.querySelector('[data-inventory-unit-hint]');
            const pieces = Math.max(1, parseInt(selected?.getAttribute('data-pieces-per-carton') || '1', 10) || 1);
            const perPiece = Math.max(0.001, parseFloat(selected?.getAttribute('data-base-qty-per-piece') || '1') || 1);
            const factor = pieces * perPiece;
            const unit = selected?.getAttribute('data-unit') || '';
            const packName = selected?.getAttribute('data-pack-name') || window.tcbLabels?.pack || 'Pack';
            const rawPack = parseFloat(entryInput?.value || '0');
            const packs = Math.max(0, Math.round(Number.isFinite(rawPack) ? rawPack : 0));
            const portion = Math.max(0, parseFloat(portionInput?.value || '0') || 0);
            const base = (packs * factor) + portion;

            if (packLabel) {
                packLabel.textContent = packName;
            }
            if (portionLabel) {
                portionLabel.textContent = unit
                    ? `${window.tcbLabels?.portion || 'Portion'} (${unit})`
                    : (window.tcbLabels?.portion || 'Portion');
            }
            if (packHint) {
                packHint.textContent = selected?.value
                    ? (selected.getAttribute('data-pack-summary') || '')
                    : '\u00A0';
            }
            if (unitHint) {
                unitHint.textContent = unit || '\u00A0';
            }
            if (baseInput) {
                baseInput.value = base > 0 ? formatPlainQty(base) : '';
            }
        };

        const bindInventoryRow = (row) => {
            syncOpeningExpiry(row);
            syncInventoryPackQty(row);
            row.querySelector('[data-inventory-product]')?.addEventListener('change', () => {
                syncOpeningExpiry(row);
                syncInventoryPackQty(row);
            });
            row.querySelector('[data-inventory-entry-qty]')?.addEventListener('input', () => {
                const entryInput = row.querySelector('[data-inventory-entry-qty]');
                if (entryInput?.value && /[.,]/.test(entryInput.value)) {
                    const n = parseFloat(entryInput.value);
                    entryInput.value = Number.isFinite(n) ? String(Math.max(0, Math.floor(n))) : '';
                }
                syncInventoryPackQty(row);
            });
            row.querySelector('[data-inventory-portion-qty]')?.addEventListener('input', () => syncInventoryPackQty(row));
        };

        const syncExpenseTotal = () => {
            if (!expenseTotal) {
                return;
            }

            let total = 0;
            form.querySelectorAll('[data-expense-amount]').forEach((input) => {
                const value = Number.parseFloat(String(input.value || '').replace(/,/g, ''));
                if (Number.isFinite(value) && value > 0) {
                    total += value;
                }
            });

            expenseTotal.textContent = `৳ ${total.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            })}`;
        };

        form.querySelector('[data-add-line]')?.addEventListener('click', () => {
            if (!lines || !template) {
                return;
            }

            const index = lines.querySelectorAll('[data-line]').length;
            lines.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
            const row = lines.lastElementChild;
            if (row) {
                bindInventoryRow(row);
            }
            window.refreshLucideIcons?.();
            syncExpenseTotal();
        });

        lines?.querySelectorAll('[data-line]').forEach((row) => bindInventoryRow(row));

        form.addEventListener('submit', () => {
            lines?.querySelectorAll('[data-line]').forEach((row) => syncInventoryPackQty(row));
        });

        lines?.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-line]');
            if (!button || !lines) {
                return;
            }

            const current = lines.querySelectorAll('[data-line]');
            if (current.length <= 1) {
                return;
            }

            button.closest('[data-line]')?.remove();
            lines.querySelectorAll('[data-line]').forEach((row, index) => {
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/^items\[\d+]/, `items[${index}]`);
                });
            });
            syncExpenseTotal();
        });

        if (expenseTotal) {
            form.addEventListener('input', (event) => {
                if (event.target.closest('[data-expense-amount]')) {
                    syncExpenseTotal();
                }
            });
            syncExpenseTotal();
        }
    });

    const dashboardCharts = document.querySelector('[data-dashboard-charts]');
    if (dashboardCharts) {
        const read = (attr) => {
            try {
                return JSON.parse(dashboardCharts.getAttribute(attr) || '{}');
            } catch {
                return {};
            }
        };

        makeChart(dashboardCharts.querySelector('[data-chart="sales_trend"]'), 'line', read('data-sales-trend'));
        makeChart(dashboardCharts.querySelector('[data-chart="location_sales"]'), 'bar', read('data-location-sales'));
        makeChart(dashboardCharts.querySelector('[data-chart="product_sales"]'), 'bar', read('data-product-sales'));
        makeChart(dashboardCharts.querySelector('[data-chart="shipment_overview"]'), 'bar', read('data-shipment-overview'));
        makeChart(dashboardCharts.querySelector('[data-chart="inventory_movement"]'), 'doughnut', read('data-inventory-movement'));
    }

    document.querySelectorAll('[data-report-chart]').forEach((wrap) => {
        try {
            const payload = JSON.parse(wrap.getAttribute('data-chart-payload') || '{}');
            const labels = payload.labels || [];
            const datasets = payload.datasets || [];
            const looksLikeDates = labels.length > 0 && labels.every((label) => /^\d{4}-\d{2}-\d{2}/.test(String(label))
                || /^\d{1,2}[\/\-]\d{1,2}/.test(String(label))
                || /\d{4}/.test(String(label)));
            let type = 'bar';

            if (datasets.length > 1) {
                type = 'bar';
            } else if (looksLikeDates) {
                type = labels.length > 14 ? 'line' : 'bar';
            } else if (labels.length >= 3 && labels.length <= 8) {
                type = 'doughnut';
            } else {
                type = 'bar';
            }

            makeChart(wrap.querySelector('canvas'), type, payload);
        } catch {
            // Ignore malformed chart payloads.
        }
    });

    document.querySelectorAll('[data-report-filters]').forEach((form) => {
        const period = form.querySelector('[name="period"]');
        const from = form.querySelector('[name="date_from"]');
        const to = form.querySelector('[name="date_to"]');

        const markCustom = () => {
            if (period) {
                period.value = 'custom';
            }
        };

        from?.addEventListener('change', markCustom);
        to?.addEventListener('change', markCustom);
    });

    const liveFilterFocusKey = 'tcb-live-filter-focus';
    try {
        const raw = sessionStorage.getItem(liveFilterFocusKey);
        if (raw) {
            sessionStorage.removeItem(liveFilterFocusKey);
            const saved = JSON.parse(raw);
            if (saved?.name && saved.path === window.location.pathname) {
                const field = document.querySelector(
                    `form.filter-bar [name="${CSS.escape(saved.name)}"], form[data-live-filter] [name="${CSS.escape(saved.name)}"]`
                );
                if (field && typeof field.focus === 'function') {
                    field.focus();
                    if (typeof field.setSelectionRange === 'function' && typeof saved.start === 'number') {
                        const len = field.value?.length ?? 0;
                        field.setSelectionRange(Math.min(saved.start, len), Math.min(saved.end ?? saved.start, len));
                    }
                }
            }
        }
    } catch {
        // Ignore focus restore failures.
    }

    document.querySelectorAll('form.filter-bar, form[data-live-filter]').forEach((form) => {
        if (form.dataset.liveFilterBound === '1') {
            return;
        }
        form.dataset.liveFilterBound = '1';

        let timer = null;
        let submitting = false;

        const submitNow = (source) => {
            if (submitting) {
                return;
            }

            const period = form.querySelector('[name="period"]');
            if (period?.value === 'custom') {
                const from = form.querySelector('[name="date_from"]');
                const to = form.querySelector('[name="date_to"]');
                if ((from && !from.value) || (to && !to.value)) {
                    return;
                }
            }

            if (source && (source.type === 'search' || source.type === 'text' || source.type === 'number')) {
                try {
                    sessionStorage.setItem(liveFilterFocusKey, JSON.stringify({
                        name: source.name,
                        start: source.selectionStart,
                        end: source.selectionEnd,
                        path: window.location.pathname,
                    }));
                } catch {
                    // Ignore storage failures.
                }
            }

            submitting = true;
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        };

        form.addEventListener('change', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            if (!target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) {
                return;
            }
            clearTimeout(timer);
            submitNow(target);
        });

        form.addEventListener('input', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLInputElement)) {
                return;
            }
            if (!['search', 'text', 'number'].includes(target.type)) {
                return;
            }
            clearTimeout(timer);
            timer = setTimeout(() => submitNow(target), 350);
        });
    });

    document.querySelectorAll('[data-pack-section]').forEach((section) => {
        const packNameInput = section.querySelector('[data-pack-name]');
        const pieceNameInput = section.querySelector('[data-piece-name]');
        const pieceNameHidden = section.querySelector('[data-piece-name-hidden]');
        const piecesInput = section.querySelector('[data-pack-pieces]');
        const piecesHidden = section.querySelector('[data-pack-pieces-hidden]');
        const qtySimple = section.querySelector('[data-pack-base-qty-simple]');
        const qtyCarton = section.querySelector('[data-pack-base-qty-carton]');
        const qtyHidden = section.querySelector('[data-pack-base-qty-hidden]');
        const helper = section.querySelector('[data-pack-helper]');
        const simpleFields = section.querySelector('[data-simple-fields]');
        const cartonFields = section.querySelector('[data-carton-fields]');
        const cartonOnly = section.querySelector('[data-carton-only]');
        const cartonPackingWrap = section.querySelector('[data-carton-packing-wrap]');
        const cartonPackingInput = section.querySelector('input[data-carton-packing]');
        const simpleQtyLabel = section.querySelector('[data-simple-qty-label]');
        const cartonCountLabel = section.querySelector('[data-carton-count-label]');
        const cartonQtyLabel = section.querySelector('[data-carton-qty-label]');
        const unitSelect = document.querySelector('[data-pack-unit-select]');
        const simpleTemplate = section.dataset.simpleTemplate || '1 :pack = :total :unit';
        const multiTemplate = section.dataset.multiTemplate || '1 :pack = :count :inner × :qty :unit = :total :unit';
        const labelSimpleQty = section.dataset.labelSimpleQty || '1 :pack = :unit';
        const labelCartonCount = section.dataset.labelCartonCount || ':inner / carton';
        const labelCartonQty = section.dataset.labelCartonQty || '1 :inner = :unit';
        const labelPacketsCount = section.dataset.labelPacketsCount || 'Packets / carton';
        const labelPacketsQty = section.dataset.labelPacketsQty || '1 packet = kg';
        const labelBottlesCount = section.dataset.labelBottlesCount || 'Bottles / carton';
        const labelBottlesQty = section.dataset.labelBottlesQty || '1 bottle = L';
        const labelPiecesCount = section.dataset.labelPiecesCount || 'Pieces / carton';
        const notePacketsCount = section.dataset.notePacketsCount || '';
        const notePacketsQty = section.dataset.notePacketsQty || '';
        const noteBottlesCount = section.dataset.noteBottlesCount || '';
        const noteBottlesQty = section.dataset.noteBottlesQty || '';
        const notePiecesCount = section.dataset.notePiecesCount || '';
        const notePiecesQty = section.dataset.notePiecesQty || '';
        const cartonCountNote = section.querySelector('[data-carton-count-note]');
        const cartonQtyNote = section.querySelector('[data-carton-qty-note]');
        const cartonQtyWrap = section.querySelector('[data-carton-qty-wrap]');
        const sizeSlot = section.querySelector('[data-pack-size-slot]');
        const previewSub = section.querySelector('[data-pack-preview-sub]');
        const fallbackUnit = section.dataset.fallbackUnit || 'kg';
        const countTemplate = section.dataset.countTemplate || '1 :pack = :count :inner';
        const noteSimplePiece = section.dataset.noteSimplePiece || '';
        const defaultPreviewSub = section.dataset.previewSub || '';
        const isCountUnit = (unit) => ['pc', 'pcs', 'pis', 'pics', 'piece', 'pieces', 'picses', 'পিস'].includes(String(unit || '').trim().toLowerCase());
        const setNote = (el, text) => {
            if (!el) return;
            const value = String(text || '').trim();
            el.textContent = value;
            el.classList.toggle('hidden', value === '');
        };

        const fillTemplate = (template, values) => {
            let text = String(template);
            Object.entries(values).forEach(([key, value]) => {
                text = text.replaceAll(`:${key}`, String(value));
            });
            return text;
        };

        const currentPack = () => packNameInput?.value || 'Bosta';
        const currentInner = () => pieceNameInput?.value || 'Packet';
        const selectedUnitAbbr = () => unitSelect?.value
            ? (unitSelect.selectedOptions?.[0]?.getAttribute('data-abbr') || '')
            : '';
        const unitFamilyOf = (unit) => {
            const value = String(unit || '').trim().toLowerCase();
            if (value === '') return '';
            if (['kg', 'g', 'kilogram', 'kilograms', 'কেজি'].includes(value)) return 'kg';
            if (['l', 'lt', 'ltr', 'liter', 'litre', 'liters', 'litres', 'ml', 'লিটার', 'লিঃ'].includes(value)) return 'l';
            if (isCountUnit(value)) return 'count';
            return 'other';
        };
        const currentUnit = () => {
            const abbr = selectedUnitAbbr() || fallbackUnit;
            return unitFamilyOf(abbr) === 'l' && abbr.toLowerCase() === 'l' ? 'L' : abbr;
        };
        const isCartonPack = () => String(currentPack()).toLowerCase() === 'carton';
        const cartonPacking = () => {
            const value = cartonPackingInput?.value || 'whole';
            if (value === 'packets' || value === 'bottles' || value === 'pieces' || value === 'inner') {
                return value === 'inner' ? 'packets' : value;
            }
            return 'whole';
        };
        const isCartonMode = () => isCartonPack() && cartonPacking() !== 'whole';
        const syncPieceFromPacking = () => {
            if (!pieceNameInput) return;
            const packing = cartonPacking();
            if (packing === 'bottles') pieceNameInput.value = 'Bottle';
            else if (packing === 'pieces') pieceNameInput.value = 'Piece';
            else if (packing === 'packets') pieceNameInput.value = 'Packet';
        };
        const packingSelect = section.querySelector('[data-carton-packing-select]');
        const syncPackingCards = () => {
            const packing = cartonPacking();
            if (packingSelect && packingSelect.value !== packing) {
                packingSelect.value = packing;
            }
        };
        const syncPackTypeChips = () => {
            // Pack type is a select; value is already the source of truth.
        };
        const syncQtyStepNumber = () => {};
        const applyCartonPacking = (packing) => {
            if (!cartonPackingInput) return;
            cartonPackingInput.value = packing;
            syncPieceFromPacking();
            syncPackingCards();
            if (packing !== 'whole') {
                if (piecesInput && Number(piecesInput.value || 1) <= 1) {
                    piecesInput.value = packing === 'bottles' ? '12' : (packing === 'pieces' ? '24' : '20');
                }
                if (qtyCarton && (!qtyCarton.value || qtyCarton.value === '0')) {
                    qtyCarton.value = '1';
                }
                // Only switch the base unit when it doesn't fit the packing — never turn liter oil into kg.
                const family = unitFamilyOf(selectedUnitAbbr());
                if (packing === 'bottles' && family !== 'l') {
                    selectUnitByAbbr('L');
                } else if (packing === 'packets' && (family === '' || family === 'count')) {
                    selectUnitByAbbr('kg');
                } else if (packing === 'pieces' && family !== 'count') {
                    selectUnitByAbbr('pc');
                }
            } else if (piecesInput) {
                piecesInput.value = '1';
            }
            updatePreview();
        };

        const selectUnitByAbbr = (abbr) => {
            if (!unitSelect || !abbr) return;
            const target = String(abbr).toLowerCase();
            const option = Array.from(unitSelect.options).find((item) => {
                const value = String(item.getAttribute('data-abbr') || '').toLowerCase();
                return value === target
                    || (target === 'l' && ['l', 'lt', 'ltr'].includes(value))
                    || (target === 'pc' && ['pc', 'pcs', 'pis', 'pics', 'piece', 'pieces', 'picses', 'পিস'].includes(value));
            });
            if (option && String(unitSelect.value) !== String(option.value)) {
                unitSelect.value = option.value;
                unitSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        const setMode = (carton) => {
            const showPackingChoice = isCartonPack();
            cartonPackingWrap?.classList.toggle('hidden', !showPackingChoice);
            simpleFields?.classList.toggle('hidden', carton);
            cartonFields?.classList.toggle('hidden', !carton);
            // piece_name is driven by packing choice (packets/bottles), keep control hidden
            cartonOnly?.classList.add('hidden');

            if (piecesInput) {
                piecesInput.disabled = !carton;
                if (!carton) piecesInput.value = '1';
            }
            if (piecesHidden) {
                piecesHidden.disabled = carton;
                piecesHidden.value = '1';
            }
            if (pieceNameHidden) {
                pieceNameHidden.disabled = carton;
                if (!carton) pieceNameHidden.value = '';
            }
            if (pieceNameInput) {
                pieceNameInput.disabled = !carton;
            }
            if (carton) syncPieceFromPacking();
        };

        const syncHiddenQty = () => {
            const carton = isCartonMode();
            const raw = carton ? qtyCarton?.value : qtySimple?.value;
            if (qtyHidden) {
                qtyHidden.value = String(Math.max(0.001, parseFloat(raw || '1') || 1));
            }
            if (!carton && piecesHidden) {
                piecesHidden.value = '1';
            }
        };

        const updatePreview = () => {
            const carton = isCartonMode();
            setMode(carton);

            const packingNow = cartonPacking();
            const unitNow = currentUnit();
            const packNow = String(currentPack()).toLowerCase();
            const isPiecePackName = ['piece', 'pc', 'pcs', 'pis', 'পিস'].includes(packNow);
            const countUnit = isCountUnit(unitNow);
            // Soap / shop piece: hide "1 piece = piece" whenever pack type is Piece.
            const simplePieceCount = !carton && isPiecePackName;
            // Inside-carton "pieces" (soap etc.): each piece is 1 stock unit — no "1 piece = piece".
            const pieceCartonCount = carton && packingNow === 'pieces';

            if (pieceCartonCount && qtyCarton) {
                qtyCarton.value = '1';
            }
            if (simplePieceCount && qtySimple) {
                qtySimple.value = '1';
            }

            syncPackTypeChips();
            syncQtyStepNumber();
            syncHiddenQty();

            const pack = currentPack();
            const packLabel = packNameInput?.selectedOptions?.[0]?.textContent?.trim() || pack;
            const inner = currentInner();
            const unit = currentUnit();
            const pieces = carton
                ? Math.max(1, parseInt(piecesInput?.value || '1', 10) || 1)
                : 1;
            const qty = Math.max(
                0.001,
                parseFloat((carton ? qtyCarton?.value : qtySimple?.value) || '1') || 1,
            );
            const totalRaw = pieces * qty;
            const total = Number.isInteger(totalRaw)
                ? String(totalRaw)
                : String(Number(totalRaw.toFixed(3)));
            const qtyLabel = Number.isInteger(qty) ? String(qty) : String(Number(qty.toFixed(3)));

            sizeSlot?.classList.toggle('hidden', simplePieceCount);
            if (simpleQtyLabel) {
                if (simplePieceCount) {
                    simpleQtyLabel.textContent = '';
                } else {
                    simpleQtyLabel.innerHTML = `${fillTemplate(labelSimpleQty, { unit, pack: packLabel })} <span class="text-red-500">*</span>`;
                }
            }
            if (previewSub) {
                previewSub.textContent = simplePieceCount ? noteSimplePiece : defaultPreviewSub;
            }

            const packing = cartonPacking();
            syncPackingCards();
            const innerLabel = pieceNameInput?.selectedOptions?.[0]?.textContent?.trim()
                || (packing === 'bottles' ? 'Bottle' : (packing === 'pieces' ? 'Piece' : 'Packet'));
            if (cartonCountLabel) {
                const countText = packing === 'bottles'
                    ? labelBottlesCount
                    : (packing === 'pieces'
                        ? labelPiecesCount
                        : (packing === 'packets' ? labelPacketsCount : fillTemplate(labelCartonCount, { inner: innerLabel })));
                cartonCountLabel.innerHTML = `${countText} <span class="text-red-500">*</span>`;
            }
            cartonFields?.classList.toggle('is-single', pieceCartonCount);
            cartonQtyWrap?.classList.toggle('hidden', pieceCartonCount);
            if (cartonQtyLabel && !pieceCartonCount) {
                const unitFamily = unitFamilyOf(unit);
                const qtyText = packing === 'bottles' && unitFamily === 'l'
                    ? labelBottlesQty
                    : (packing === 'packets' && unitFamily === 'kg'
                        ? labelPacketsQty
                        : fillTemplate(labelCartonQty, { unit, inner: innerLabel }));
                cartonQtyLabel.innerHTML = `${qtyText} <span class="text-red-500">*</span>`;
            }
            setNote(
                cartonCountNote,
                packing === 'bottles'
                    ? noteBottlesCount
                    : (pieceCartonCount
                        ? notePiecesCount
                        : (packing === 'packets' ? notePacketsCount : '')),
            );
            setNote(
                cartonQtyNote,
                pieceCartonCount
                    ? ''
                    : (packing === 'bottles'
                        ? noteBottlesQty
                        : (packing === 'pieces' ? notePiecesQty : notePacketsQty)),
            );

            if (helper) {
                if (pieceCartonCount) {
                    helper.textContent = fillTemplate(countTemplate, {
                        pack: packLabel,
                        count: pieces,
                        inner: innerLabel,
                    });
                } else if (simplePieceCount) {
                    helper.textContent = fillTemplate(section.dataset.pieceCountTemplate || '1 :pack', { pack: packLabel });
                } else if (carton) {
                    helper.textContent = fillTemplate(multiTemplate, {
                        pack: packLabel,
                        count: pieces,
                        inner: innerLabel,
                        qty: qtyLabel,
                        unit,
                        total,
                    });
                } else {
                    helper.textContent = fillTemplate(simpleTemplate, {
                        pack: packLabel,
                        total,
                        unit,
                    });
                }
            }

            const priceSection = document.querySelector('[data-price-section]');
            if (priceSection) {
                const packing = isCartonPack() ? cartonPacking() : 'whole';
                const packKey = String(currentPack()).toLowerCase();
                const sellUnit = packing === 'bottles'
                    ? (pieceNameInput?.selectedOptions?.[0]?.textContent?.trim() || 'Bottle')
                    : (packing === 'pieces'
                        ? (pieceNameInput?.selectedOptions?.[0]?.textContent?.trim() || 'Piece')
                        : (packing === 'packets'
                            ? (pieceNameInput?.selectedOptions?.[0]?.textContent?.trim() || 'Packet')
                            : packLabel));
                const isPieceSell = packing === 'pieces' || packKey === 'piece';
                const unitKey = String(unit).toLowerCase();
                const isWeightOrVolumeUnit = ['kg', 'l', 'lt', 'ltr', 'liter', 'litre', 'কেজি', 'লিটার', 'লিঃ']
                    .includes(unitKey);
                const showLoose = isWeightOrVolumeUnit && !isPieceSell;

                const packPriceInput = priceSection.querySelector('[data-pack-selling-price]');
                const basePriceInput = priceSection.querySelector('[data-base-selling-price]');
                const looseCard = priceSection.querySelector('[data-loose-price-card]');
                const priceGrid = priceSection.querySelector('[data-price-card-grid]');
                const sectionSub = priceSection.querySelector('[data-price-section-sub]');
                const packPriceLabel = packPriceInput?.closest('.price-card')?.querySelector('label')
                    || packPriceInput?.closest('div')?.querySelector('label');
                const basePriceLabel = basePriceInput?.closest('.price-card')?.querySelector('label')
                    || basePriceInput?.closest('div')?.querySelector('label');
                const sellNote = priceSection.querySelector('[data-sell-price-note]');
                const sellLabelTemplate = priceSection.dataset.labelSellPrice || 'Price per 1 :pack';
                const baseLabelTemplate = priceSection.dataset.labelBasePrice || 'Loose price per :unit';

                if (looseCard) {
                    looseCard.classList.toggle('hidden', !showLoose);
                    looseCard.hidden = !showLoose;
                }
                if (priceGrid) {
                    priceGrid.classList.toggle('is-single', !showLoose);
                }
                if (sectionSub) {
                    sectionSub.textContent = showLoose
                        ? (priceSection.dataset.subWithLoose || sectionSub.textContent)
                        : (priceSection.dataset.subPackOnly || sectionSub.textContent);
                }

                if (packPriceLabel) {
                    packPriceLabel.innerHTML = `${fillTemplate(sellLabelTemplate, { pack: sellUnit })} <span class="text-red-500">*</span>`;
                }
                if (basePriceLabel) {
                    basePriceLabel.innerHTML = fillTemplate(baseLabelTemplate, { unit });
                }
                if (sellNote) {
                    if (packing === 'bottles' || (!carton && packKey === 'bottle')) {
                        sellNote.textContent = priceSection.dataset.noteSellBottle || '';
                    } else if (isPieceSell) {
                        sellNote.textContent = priceSection.dataset.noteSellPiece || '';
                    } else if (packing === 'packets' || (!carton && packKey === 'packet')) {
                        sellNote.textContent = priceSection.dataset.noteSellPacket || '';
                    } else {
                        sellNote.textContent = priceSection.dataset.noteSellPack || '';
                    }
                }
                if (basePriceInput) {
                    basePriceInput.required = false;
                    if (!showLoose) {
                        basePriceInput.value = '';
                    }
                }
                if (packPriceInput) {
                    packPriceInput.required = true;
                }

                const pricePreview = priceSection.querySelector('[data-price-preview]');
                const basePrice = showLoose ? parseFloat(basePriceInput?.value || '0') : NaN;
                const packPrice = parseFloat(packPriceInput?.value || '0');
                if (pricePreview) {
                    if (Number.isFinite(packPrice) && packPrice > 0) {
                        const factor = ['bottles', 'packets', 'pieces'].includes(packing)
                            ? qty
                            : (pieces * qty);
                        const loose = showLoose && Number.isFinite(basePrice) && basePrice > 0
                            ? basePrice
                            : (showLoose && factor > 0 ? packPrice / factor : 0);
                        pricePreview.textContent = showLoose && Number.isFinite(loose) && loose > 0
                            ? `1 ${sellUnit} = ৳ ${packPrice.toFixed(2)} · 1 ${unit} ≈ ৳ ${loose.toFixed(2)}`
                            : `1 ${sellUnit} = ৳ ${packPrice.toFixed(2)}`;
                    } else if (showLoose && Number.isFinite(basePrice) && basePrice > 0) {
                        const factor = ['bottles', 'packets', 'pieces'].includes(packing) ? qty : (pieces * qty);
                        pricePreview.textContent = `1 ${sellUnit} ≈ ৳ ${(basePrice * factor).toFixed(2)}`;
                    } else {
                        pricePreview.textContent = '';
                    }
                }
            }
        };

        const applyPreset = (source) => {
            if (!source) return;
            const mode = source.dataset.mode || 'simple';
            const pack = source.dataset.pack || 'Bosta';
            const inner = source.dataset.inner || 'Packet';
            const pieces = source.dataset.pieces || '1';
            const qty = source.dataset.qty || '1';
            const unit = source.dataset.unit || 'kg';
            let packing = source.dataset.cartonPacking
                || (mode === 'carton' ? 'packets' : 'whole');
            if (packing === 'inner') {
                const innerKey = String(inner).toLowerCase();
                packing = innerKey === 'bottle' ? 'bottles' : (innerKey === 'piece' ? 'pieces' : 'packets');
            }

            if (packNameInput) packNameInput.value = pack;
            if (cartonPackingInput) cartonPackingInput.value = packing;
            if (pieceNameInput) {
                pieceNameInput.value = packing === 'bottles'
                    ? 'Bottle'
                    : (packing === 'pieces' ? 'Piece' : (packing === 'packets' ? 'Packet' : inner));
            }
            if (piecesInput) piecesInput.value = pieces;
            if (qtySimple) qtySimple.value = qty;
            if (qtyCarton) qtyCarton.value = qty;
            selectUnitByAbbr(unit);
            setMode(packing !== 'whole' && String(pack).toLowerCase() === 'carton');
            syncPackingCards();
            updatePreview();
        };

        const presetSelect = section.querySelector('[data-pack-preset-select]');
        presetSelect?.addEventListener('change', () => {
            const option = presetSelect.selectedOptions?.[0];
            if (!option || !option.value) return;
            applyPreset(option);
        });

        packingSelect?.addEventListener('change', () => {
            applyCartonPacking(packingSelect.value || 'packets');
        });

        packNameInput?.addEventListener('change', () => {
            syncPackTypeChips();
            if (isCartonPack()) {
                // Inside follows the base unit: liter → bottles (oil), piece → pieces (soap), else packets.
                const family = unitFamilyOf(selectedUnitAbbr());
                let packing = cartonPackingInput?.value && cartonPackingInput.value !== 'whole'
                    ? cartonPackingInput.value
                    : 'packets';
                if (family === 'l' && packing === 'packets') packing = 'bottles';
                if (family === 'count' && packing === 'packets') packing = 'pieces';
                applyCartonPacking(packing);
                return;
            }
            if (piecesInput) {
                piecesInput.value = '1';
            }
            const packKey = String(currentPack()).toLowerCase();
            const family = unitFamilyOf(selectedUnitAbbr());
            if (packKey === 'piece') {
                if (qtySimple) qtySimple.value = '1';
                selectUnitByAbbr('pc');
            } else if (packKey === 'bottle' && family !== 'l') {
                selectUnitByAbbr('L');
            } else if ((packKey === 'bosta' || packKey === 'packet') && (family === '' || family === 'count')) {
                selectUnitByAbbr('kg');
            }
            updatePreview();
        });
        cartonPackingInput?.addEventListener('change', () => {
            applyCartonPacking(cartonPacking());
        });
        pieceNameInput?.addEventListener('change', updatePreview);
        piecesInput?.addEventListener('input', updatePreview);
        qtySimple?.addEventListener('input', updatePreview);
        qtyCarton?.addEventListener('input', updatePreview);
        unitSelect?.addEventListener('change', () => {
            if (isCartonPack()) {
                const family = unitFamilyOf(selectedUnitAbbr());
                const packing = cartonPacking();
                if (family === 'l' && packing === 'packets') {
                    applyCartonPacking('bottles');
                    return;
                }
                if (family === 'count' && packing === 'packets') {
                    applyCartonPacking('pieces');
                    return;
                }
            }
            updatePreview();
        });
        section.closest('form')?.addEventListener('submit', () => {
            updatePreview();
        });
        updatePreview();
    });

    const csrfToken = () => readCsrfToken();

    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) {
            return;
        }
        // Keep dialogs on <body> so fixed centering is never clipped by page overflow.
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        modal.hidden = false;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        refreshIcons();
        modal.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    };

    const closeModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) {
            return;
        }
        modal.hidden = true;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.ui-modal:not([hidden])')) {
            document.body.classList.remove('overflow-hidden');
        }
    };

    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => openModal(btn.getAttribute('data-modal-open')));
    });

    let detailPreviewController = null;

    document.querySelectorAll('[data-detail-preview], [data-inventory-preview]').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-url');
            const title = button.getAttribute('data-title') || '';
            const subtitle = button.getAttribute('data-subtitle') || '';
            const loadingLabel = button.getAttribute('data-loading') || window.tcbLabels?.loading || 'Loading…';
            const modalId = 'detail-preview-modal';
            const modal = document.getElementById(modalId);
            const titleEl = modal?.querySelector('[data-detail-preview-title]');
            const subtitleEl = modal?.querySelector('[data-detail-preview-subtitle]');
            const bodyEl = modal?.querySelector('[data-detail-preview-body]');

            if (!url || !modal || !bodyEl) {
                return;
            }

            if (titleEl) {
                titleEl.textContent = title || titleEl.textContent;
            }
            if (subtitleEl) {
                subtitleEl.textContent = subtitle;
            }

            if (detailPreviewController) {
                detailPreviewController.abort();
            }
            detailPreviewController = new AbortController();

            bodyEl.innerHTML = `<p class="text-sm font-medium text-ink-muted">${loadingLabel}</p>`;
            openModal(modalId);

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: detailPreviewController.signal,
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                bodyEl.innerHTML = await response.text();
                labelStackedTables(bodyEl);
                refreshIcons();
            } catch (error) {
                if (error?.name === 'AbortError') {
                    return;
                }
                bodyEl.innerHTML = `<p class="ui-modal-error">${error?.message || window.tcbLabels?.loadDetailsFailed || 'Unable to load details.'}</p>`;
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.getAttribute('data-modal-close')));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        document.querySelectorAll('.ui-modal:not([hidden])').forEach((modal) => closeModal(modal.id));
    });

    document.querySelectorAll('[data-quick-create-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            event.stopPropagation();

            if (form.dataset.submitting === '1') {
                return;
            }

            const type = form.getAttribute('data-quick-create-form');
            const select = document.querySelector(form.getAttribute('data-target-select') || '');
            const errorBox = form.querySelector('[data-quick-create-error]');
            const submitBtn = form.querySelector('button[type="submit"]');
            const modal = form.closest('.ui-modal');

            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = '';
            }

            const ensureOption = (target, value, label, attrs = {}) => {
                if (!target) {
                    return;
                }

                const id = String(value);
                let option = [...target.options].find((item) => item.value === id);
                if (!option) {
                    option = new Option(label, id, true, true);
                    Object.entries(attrs).forEach(([key, attrValue]) => {
                        option.setAttribute(key, attrValue);
                    });
                    target.add(option);
                } else {
                    option.text = label;
                    option.selected = true;
                    Object.entries(attrs).forEach(([key, attrValue]) => {
                        option.setAttribute(key, attrValue);
                    });
                }

                target.value = id;
                if (target.value !== id) {
                    option.selected = true;
                    target.selectedIndex = option.index;
                }
                target.dispatchEvent(new Event('input', { bubbles: true }));
                target.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const fillTargets = (selector, value, label, attrs = {}) => {
                const nodes = new Set(
                    [
                        select,
                        ...(selector ? document.querySelectorAll(selector) : []),
                    ].filter(Boolean),
                );
                nodes.forEach((target) => ensureOption(target, value, label, attrs));
            };

            form.dataset.submitting = '1';
            submitBtn?.setAttribute('disabled', 'disabled');

            try {
                const token = await refreshCsrfToken({ force: true });
                applyCsrfToken(token);
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token || csrfToken() || '',
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const firstError = payload?.errors
                        ? Object.values(payload.errors).flat()[0]
                        : (payload?.message || 'Unable to save.');
                    if (errorBox) {
                        errorBox.hidden = false;
                        errorBox.textContent = firstError;
                    }
                    return;
                }

                const targetSelector = form.getAttribute('data-target-select') || '';

                if (type === 'category' && payload.category) {
                    fillTargets(targetSelector, payload.category.id, payload.category.name);
                }

                if (type === 'unit' && payload.unit) {
                    fillTargets(
                        targetSelector,
                        payload.unit.id,
                        `${payload.unit.name} (${payload.unit.abbreviation})`,
                        { 'data-abbr': payload.unit.abbreviation || '' },
                    );
                }

                if (type === 'brand' && payload.brand) {
                    fillTargets(targetSelector, payload.brand.id, payload.brand.name);
                }

                if (type === 'location' && payload.location) {
                    const locationLabel = payload.location.code
                        ? `${payload.location.name} (${payload.location.code})`
                        : payload.location.name;
                    fillTargets(
                        targetSelector || '[data-location-select], [data-user-location-select]',
                        payload.location.id,
                        locationLabel,
                    );

                    document.querySelectorAll('[data-location-empty-hint]').forEach((hint) => {
                        hint.hidden = true;
                    });

                    document.querySelectorAll('[data-user-form]').forEach((root) => {
                        const roleSelect = root.querySelector('[data-user-role-select]');
                        const locationSelect = root.querySelector('[data-user-location-select]');
                        let ownerRoleIds = [];
                        try {
                            ownerRoleIds = JSON.parse(root.getAttribute('data-owner-role-ids') || '[]');
                        } catch {
                            ownerRoleIds = [];
                        }
                        const isOwnerRole = ownerRoleIds.includes(String(roleSelect?.value || ''));
                        if (locationSelect && !isOwnerRole) {
                            locationSelect.required = true;
                        }
                        root.querySelector('[data-location-help-staff]')?.toggleAttribute('hidden', isOwnerRole);
                        root.querySelector('[data-location-help-owner]')?.toggleAttribute('hidden', !isOwnerRole);
                    });
                }

                const categorySelect = document.querySelector('[data-category-select]');
                const unitSelect = document.querySelector('[data-unit-select]');
                const saveBtn = document.querySelector('[data-product-save]');
                if (saveBtn && categorySelect?.options.length > 1 && unitSelect?.options.length > 1) {
                    saveBtn.removeAttribute('disabled');
                }

                form.reset();
                if (modal?.id) {
                    closeModal(modal.id);
                }
            } catch {
                if (errorBox) {
                    errorBox.hidden = false;
                    errorBox.textContent = 'Unable to save. Please try again.';
                }
            } finally {
                form.dataset.submitting = '0';
                submitBtn?.removeAttribute('disabled');
            }
        });
    });

    document.querySelectorAll('[data-login-page]').forEach((page) => {
        const form = page.querySelector('[data-login-form]');
        const passwordInput = page.querySelector('[data-password-input]');
        const toggle = page.querySelector('[data-password-toggle]');
        const eyeShow = toggle?.querySelector('[data-eye-show]');
        const eyeHide = toggle?.querySelector('[data-eye-hide]');
        const submit = page.querySelector('[data-login-submit]');
        const label = submit?.querySelector('[data-submit-label]');
        const loading = submit?.querySelector('[data-submit-loading]');

        toggle?.addEventListener('click', () => {
            if (!passwordInput) {
                return;
            }

            const willShow = passwordInput.type === 'password';
            passwordInput.type = willShow ? 'text' : 'password';
            eyeShow?.classList.toggle('hidden', willShow);
            eyeHide?.classList.toggle('hidden', !willShow);
            toggle.setAttribute('aria-label', willShow
                ? (window.tcbLabels?.hidePassword || 'Hide password')
                : (window.tcbLabels?.showPassword || 'Show password'));
        });

        form?.addEventListener('submit', () => {
            if (!submit) {
                return;
            }
            submit.disabled = true;
            label?.classList.add('hidden');
            loading?.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-user-form]').forEach((root) => {
        const roleSelect = root.querySelector('[data-user-role-select]');
        const locationSelect = root.querySelector('[data-user-location-select]');
        const requiredMark = root.querySelector('[data-location-required-mark]');
        const helpStaff = root.querySelector('[data-location-help-staff]');
        const helpOwner = root.querySelector('[data-location-help-owner]');
        let ownerRoleIds = [];

        try {
            ownerRoleIds = JSON.parse(root.getAttribute('data-owner-role-ids') || '[]');
        } catch (error) {
            ownerRoleIds = [];
        }

        const syncLocationRequirement = () => {
            if (!locationSelect) {
                return;
            }

            const isOwner = ownerRoleIds.includes(String(roleSelect?.value || ''));
            const hasLocations = locationSelect.options.length > 1;

            locationSelect.required = !isOwner && hasLocations;
            requiredMark?.toggleAttribute('hidden', isOwner);
            helpStaff?.toggleAttribute('hidden', isOwner);
            helpOwner?.toggleAttribute('hidden', !isOwner);
        };

        roleSelect?.addEventListener('change', syncLocationRequirement);
        syncLocationRequirement();
    });
});

window.refreshLucideIcons = refreshIcons;
