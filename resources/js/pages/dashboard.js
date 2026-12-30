import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { createPriorityBadge, createStatusBadge } from '../lib/badges';
import { translateCategory } from '../lib/category';
import { clear, el, formatRelativeTime } from '../lib/dom';
import { t, translatePriority, translateStatus } from '../lib/i18n';
import { listenForActivity, showActivityNotice } from '../lib/realtime';
import { readCreateFields, renderCreateFields } from './ticketFields';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

const STATUS_META = [
    { key: 'open', dot: 'bg-indigo-500' },
    { key: 'in_progress', dot: 'bg-amber-500' },
    { key: 'resolved', dot: 'bg-emerald-500' },
    { key: 'closed', dot: 'bg-slate-400' },
];

const PRIORITY_META = [
    { key: 'low', dot: 'bg-slate-400' },
    { key: 'medium', dot: 'bg-indigo-500' },
    { key: 'high', dot: 'bg-amber-500' },
    { key: 'urgent', dot: 'bg-red-500' },
];

export async function initDashboardPage() {
    const authGate = document.getElementById('auth-gate');
    const content = document.getElementById('dashboard-content');
    const errorBanner = document.getElementById('dashboard-error');
    const errorText = document.getElementById('dashboard-error-text');
    const retryBtn = document.getElementById('dashboard-retry-btn');
    const refreshBtn = document.getElementById('refresh-tickets-btn');
    const newTicketBtn = document.getElementById('new-ticket-btn');
    const headerCount = document.getElementById('header-ticket-count');
    const statsScopeNote = document.getElementById('stats-scope-note');

    const statusGrid = document.getElementById('stats-status-grid');
    const priorityGrid = document.getElementById('stats-priority-grid');
    const tableBody = document.getElementById('tickets-table-body');
    const emptyState = document.getElementById('tickets-empty-state');
    const emptyTitle = document.getElementById('empty-state-title');
    const emptyDesc = document.getElementById('empty-state-description');
    const emptyAction = document.getElementById('empty-state-action');
    const emptyReset = document.getElementById('empty-state-reset');
    const showingText = document.getElementById('tickets-showing-text');
    const pagination = document.getElementById('tickets-pagination');
    const pagePrevBtn = document.getElementById('page-prev-btn');
    const pageNextBtn = document.getElementById('page-next-btn');
    const pageIndicator = document.getElementById('page-indicator');

    const searchInput = document.getElementById('ticket-search');
    const statusSelect = document.getElementById('filter-status');
    const prioritySelect = document.getElementById('filter-priority');
    const clearFiltersBtn = document.getElementById('clear-filters-btn');
    const assigneeSelect = document.getElementById('filter-assignee');
    const tagSelect = document.getElementById('filter-tag');

    const createModal = document.getElementById('create-ticket-modal');
    const createForm = document.getElementById('create-ticket-form');
    const createError = document.getElementById('create-ticket-error');
    const adminCreateFields = document.getElementById('admin-create-fields');
    const submitCreateBtn = document.getElementById('submit-create-ticket-btn');
    const closeCreateBtn = document.getElementById('close-create-modal-btn');
    const cancelCreateBtn = document.getElementById('cancel-create-modal-btn');

    const state = {
        user: null,
        tickets: [],
        matching: 0,
        stats: null,
        page: 1,
        lastPage: 1,
        total: 0,
        filters: {
            search: '',
            status: '',
            priority: '',
            assignee: '',
            tag: '',
        },
    };

    const showAuthGate = () => {
        renderSidebarUser(null);
        authGate?.classList.remove('hidden');
        content?.classList.add('hidden');
        newTicketBtn?.classList.add('hidden');
    };

    const renderStatsSkeletons = () => {
        const makeCard = () =>
            el('div', { className: 'saas-surface p-4 space-y-2.5' }, [
                el('div', { className: 'skeleton h-3 w-20' }),
                el('div', { className: 'skeleton h-7 w-12' }),
            ]);
        clear(statusGrid);
        clear(priorityGrid);
        for (let i = 0; i < 4; i++) {
            statusGrid?.appendChild(makeCard());
            priorityGrid?.appendChild(makeCard());
        }
    };

    const renderTableSkeletons = () => {
        clear(tableBody);
        emptyState?.classList.add('hidden');
        for (let i = 0; i < 5; i++) {
            tableBody?.appendChild(
                el('tr', {}, [
                    el('td', { className: 'py-3.5 px-4' }, el('div', { className: 'skeleton h-4 w-10' })),
                    el('td', { className: 'py-3.5 px-4 space-y-1.5' }, [
                        el('div', { className: 'skeleton h-4 w-48 max-w-full' }),
                        el('div', { className: 'skeleton h-3 w-72 max-w-full' }),
                    ]),
                    el('td', { className: 'py-3.5 px-4 hidden sm:table-cell' }, el('div', { className: 'skeleton h-4 w-16' })),
                    el('td', { className: 'py-3.5 px-4' }, el('div', { className: 'skeleton h-5 w-20 rounded-full' })),
                    el('td', { className: 'py-3.5 px-4' }, el('div', { className: 'skeleton h-5 w-16 rounded-full' })),
                    el('td', { className: 'py-3.5 px-4 hidden md:table-cell' }, el('div', { className: 'skeleton h-4 w-20 ms-auto' })),
                ])
            );
        }
    };

    const renderStats = () => {
        const statusCounts = state.stats?.status ?? {};
        const priorityCounts = state.stats?.priority ?? {};

        const makeStatCard = (label, dot, count, isSelected, onClick) =>
            el(
                'button',
                {
                    type: 'button',
                    onClick,
                    'aria-pressed': String(isSelected),
                    className: `saas-surface p-4 text-start w-full hover:border-primary/45 focus-visible:border-primary ${isSelected ? 'border-primary ring-1 ring-primary/30 bg-primary/5' : ''}`,
                },
                [
                    el('div', { className: 'flex items-center gap-2 text-xs font-medium text-base-content/65' }, [
                        el('span', { className: `w-2 h-2 rounded-full shrink-0 ${dot}`, 'aria-hidden': 'true' }),
                        label,
                    ]),
                    el('p', {
                        className: 'mt-2 text-2xl font-semibold tracking-tight tabular-nums',
                        text: String(count),
                    }),
                ]
            );

        clear(statusGrid);
        STATUS_META.forEach((item) => {
            const active = state.filters.status === item.key;
            statusGrid?.appendChild(
                makeStatCard(translateStatus(item.key), item.dot, statusCounts[item.key] ?? 0, active, () => {
                    state.filters.status = active ? '' : item.key;
                    if (statusSelect) statusSelect.value = state.filters.status;
                    applyFilters();
                })
            );
        });

        clear(priorityGrid);
        PRIORITY_META.forEach((item) => {
            const active = state.filters.priority === item.key;
            priorityGrid?.appendChild(
                makeStatCard(translatePriority(item.key), item.dot, priorityCounts[item.key] ?? 0, active, () => {
                    state.filters.priority = active ? '' : item.key;
                    if (prioritySelect) prioritySelect.value = state.filters.priority;
                    applyFilters();
                })
            );
        });

        const total = state.stats?.total ?? 0;
        if (statsScopeNote) {
            const csat = state.stats?.csat;
            statsScopeNote.textContent = csat?.count
                ? `${t('total_count', { total })} · ${t('csat_average', { average: csat.average, count: csat.count })}`
                : t('total_count', { total });
        }
        if (headerCount) {
            headerCount.textContent = String(total);
            headerCount.classList.remove('hidden');
        }
    };

    const hasActiveFilters = () =>
        Boolean(Object.values(state.filters).some((value) => value.trim()));

    const renderTable = () => {
        const activeFilters = hasActiveFilters();
        const canCreate = state.user && (state.user.role === 'customer' || state.user.role === 'admin');

        clearFiltersBtn?.classList.toggle('hidden', !activeFilters);
        clear(tableBody);

        if (state.tickets.length === 0) {
            emptyState?.classList.remove('hidden');
            if (activeFilters) {
                if (emptyTitle) emptyTitle.textContent = t('empty_match_title');
                if (emptyDesc) emptyDesc.textContent = t('empty_match_desc');
                emptyAction?.classList.add('hidden');
                emptyReset?.classList.remove('hidden');
            } else {
                if (emptyTitle) emptyTitle.textContent = t('empty_none_title');
                if (emptyDesc) {
                    emptyDesc.textContent = t(canCreate ? 'empty_none_create' : 'empty_none_wait');
                }
                emptyAction?.classList.toggle('hidden', !canCreate);
                emptyReset?.classList.add('hidden');
            }
            if (showingText) showingText.textContent = t(activeFilters ? 'zero_matching' : 'zero_tickets');
            pagination?.classList.add('hidden');
            return;
        }

        emptyState?.classList.add('hidden');

        const totalPages = state.lastPage;
        const start = (state.page - 1) * 15;
        const pageItems = state.tickets;

        for (const ticket of pageItems) {
            const navigate = () => {
                window.location.href = `/tickets/${ticket.id}`;
            };

            const row = el(
                'tr',
                {
                    className: 'saas-row cursor-pointer',
                    tabIndex: 0,
                    role: 'link',
                    'aria-label': t('open_ticket_aria', { id: ticket.id, title: ticket.title || '' }),
                    onClick: navigate,
                    onKeydown: (event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            navigate();
                        }
                    },
                },
                [
                    el('td', {
                        className: 'py-3.5 px-4 text-xs font-mono text-base-content/55 tabular-nums whitespace-nowrap',
                    }, el('span', { className: 'ltr-isolate', text: `#${ticket.id}` })),
                    el('td', { className: 'py-3.5 px-4 max-w-md' }, [
                        el('p', {
                            dir: 'auto',
                            className: 'font-medium text-base-content truncate',
                            text: ticket.title || t('untitled_ticket'),
                        }),
                        el('p', {
                            dir: 'auto',
                            className: 'text-xs text-base-content/60 truncate mt-0.5',
                            text: ticket.description || '',
                        }),
                    ]),
                    el('td', { className: 'py-3.5 px-4 hidden sm:table-cell whitespace-nowrap' }, [
                        ticket.category
                            ? el('span', {
                                  dir: 'auto',
                                  className: 'px-2 py-0.5 rounded-md text-xs bg-base-300 text-base-content/75',
                                  text: translateCategory(ticket.category),
                              })
                            : el('span', { className: 'text-xs text-base-content/40', text: t('pending') }),
                    ]),
                    el('td', { className: 'py-3.5 px-4 whitespace-nowrap' }, [
                        createStatusBadge(ticket.status),
                        ticket.auto_reply?.outcome === 'human' && !['resolved', 'closed'].includes(ticket.status)
                            ? el('span', { className: 'badge badge-warning badge-sm ms-1', text: t('needs_person') })
                            : null,
                    ]),
                    el('td', { className: 'py-3.5 px-4 whitespace-nowrap' }, createPriorityBadge(ticket.priority)),
                    el('td', {
                        className: 'py-3.5 px-4 hidden md:table-cell text-end text-xs text-base-content/55 whitespace-nowrap tabular-nums',
                        text: formatRelativeTime(ticket.updated_at || ticket.created_at),
                    }),
                ]
            );

            tableBody?.appendChild(row);
        }

        if (showingText) {
            showingText.textContent = t(activeFilters ? 'showing_filtered' : 'showing_tickets', {
                from: start + 1,
                to: start + pageItems.length,
                total: state.matching,
            });
        }

        if (totalPages > 1) {
            pagination?.classList.remove('hidden');
            if (pageIndicator) pageIndicator.textContent = `${state.page} / ${totalPages}`;
            if (pagePrevBtn) pagePrevBtn.disabled = state.page <= 1;
            if (pageNextBtn) pageNextBtn.disabled = state.page >= totalPages;
        } else {
            pagination?.classList.add('hidden');
        }
    };

    const renderAll = () => {
        renderStats();
        renderTable();
    };

    // Only the newest request may paint: a slow earlier search must not overwrite it.
    let requestId = 0;

    const ticketsUrl = () => {
        const params = new URLSearchParams({ page: String(state.page) });
        for (const [key, value] of Object.entries(state.filters)) {
            if (value.trim()) params.set(key, value.trim());
        }
        return `/api/tickets?${params}`;
    };

    const showLoadError = (error) => {
        if (error instanceof ApiError && error.status === 401) {
            showAuthGate();
            return;
        }
        const msg = error instanceof ApiError ? error.message : t('unable_load_tickets');
        if (errorText) errorText.textContent = msg;
        errorBanner?.classList.remove('hidden');
        clear(tableBody);
        clear(statusGrid);
        clear(priorityGrid);
        if (showingText) showingText.textContent = t('failed_load_tickets');
        showToast(msg, 'error');
    };

    const loadPage = async () => {
        const current = ++requestId;
        const response = await apiRequest(ticketsUrl());
        if (current !== requestId) return false;

        state.tickets = Array.isArray(response?.data) ? response.data : [];
        state.lastPage = Number(response?.meta?.last_page || 1);
        state.matching = Number(response?.meta?.total ?? state.tickets.length);
        return true;
    };

    const applyFilters = async () => {
        state.page = 1;
        errorBanner?.classList.add('hidden');
        try {
            if (await loadPage()) renderAll();
        } catch (error) {
            showLoadError(error);
        }
    };

    const goToPage = async (page) => {
        state.page = page;
        try {
            if (await loadPage()) renderTable();
        } catch (error) {
            showLoadError(error);
        }
    };

    const loadTickets = async (showSpinnerToast = false) => {
        errorBanner?.classList.add('hidden');
        renderStatsSkeletons();
        renderTableSkeletons();
        state.page = 1;

        try {
            const [stats] = await Promise.all([apiRequest('/api/tickets/stats'), loadPage()]);
            state.stats = stats?.data ?? null;
            renderAll();

            if (showSpinnerToast) {
                showToast(t('tickets_refreshed'), 'info');
            }
        } catch (error) {
            showLoadError(error);
        }
    };

    const clearFilters = () => {
        state.filters = { search: '', status: '', priority: '', assignee: '', tag: '' };
        if (tagSelect) tagSelect.value = '';
        if (assigneeSelect) assigneeSelect.value = '';
        if (searchInput) searchInput.value = '';
        if (statusSelect) statusSelect.value = '';
        if (prioritySelect) prioritySelect.value = '';
        applyFilters();
    };

    let searchTimer;
    searchInput?.addEventListener('input', () => {
        state.filters.search = searchInput.value;
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(applyFilters, 300);
    });

    for (const [select, key] of [[statusSelect, 'status'], [prioritySelect, 'priority'], [assigneeSelect, 'assignee'], [tagSelect, 'tag']]) {
        select?.addEventListener('change', () => {
            state.filters[key] = select.value;
            applyFilters();
        });
    }

    clearFiltersBtn?.addEventListener('click', clearFilters);
    emptyReset?.addEventListener('click', clearFilters);
    retryBtn?.addEventListener('click', () => loadTickets(false));
    refreshBtn?.addEventListener('click', () => loadTickets(true));

    pagePrevBtn?.addEventListener('click', () => {
        if (state.page > 1) {
            goToPage(state.page - 1);
        }
    });

    pageNextBtn?.addEventListener('click', () => {
        if (state.page < state.lastPage) {
            goToPage(state.page + 1);
        }
    });

    document.addEventListener('keydown', (event) => {
        const tag = event.target?.tagName;
        const isTyping = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || event.target?.isContentEditable;
        if (event.key === '/' && !isTyping && !createModal?.open) {
            event.preventDefault();
            searchInput?.focus();
        }
    });

    const clearCreateErrors = () => {
        if (createError) {
            createError.classList.add('hidden');
            createError.textContent = '';
        }
        document.querySelectorAll('[data-create-error]').forEach((node) => {
            node.classList.add('hidden');
            node.textContent = '';
        });
    };

    const openCreateModal = () => {
        clearCreateErrors();
        createForm?.reset();
        const isAdmin = state.user?.role === 'admin';
        adminCreateFields?.classList.toggle('hidden', !isAdmin);
        createModal?.showModal();
        renderCreateFields().catch(() => {});
        document.getElementById('create-title')?.focus();
    };

    const closeCreateModal = () => {
        createModal?.close();
    };

    newTicketBtn?.addEventListener('click', openCreateModal);
    emptyAction?.addEventListener('click', openCreateModal);
    closeCreateBtn?.addEventListener('click', closeCreateModal);
    cancelCreateBtn?.addEventListener('click', closeCreateModal);

    createForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearCreateErrors();
        if (!submitCreateBtn) return;

        const isAdmin = state.user?.role === 'admin';
        const payload = {
            title: document.getElementById('create-title')?.value.trim() || '',
            description: document.getElementById('create-description')?.value.trim() || '',
        };
        const categoryVal = document.getElementById('create-category')?.value.trim() || '';
        if (categoryVal) {
            payload.category = categoryVal;
        }
        if (isAdmin) {
            payload.status = document.getElementById('create-status')?.value || 'open';
            payload.priority = document.getElementById('create-priority')?.value || 'medium';
        }

        const customValues = readCreateFields();
        if (customValues) {
            payload.custom_fields = customValues;
        }

        submitCreateBtn.disabled = true;
        submitCreateBtn.textContent = t('creating_ticket_btn');

        try {
            const response = await apiRequest('/api/tickets', { method: 'POST', body: payload });
            const created = response?.data;
            closeCreateModal();
            showToast(t('ticket_created', { id: created?.id ?? '' }), 'success');
            await loadTickets(false);
        } catch (error) {
            const msg = error instanceof ApiError ? error.message : t('create_failed');
            if (createError) {
                createError.textContent = msg;
                createError.classList.remove('hidden');
            }
            if (error instanceof ApiError && error.errors) {
                for (const [field, messages] of Object.entries(error.errors)) {
                    const target = document.querySelector(`[data-create-error="${field}"]`);
                    if (target && Array.isArray(messages) && messages.length > 0) {
                        target.textContent = String(messages[0]);
                        target.classList.remove('hidden');
                    }
                }
            }
            showToast(msg, 'error');
        } finally {
            submitCreateBtn.disabled = false;
            submitCreateBtn.textContent = t('create_ticket_btn');
        }
    });

    try {
        const user = await fetchCurrentUser();
        if (!user) {
            showAuthGate();
            return;
        }

        state.user = user;
        renderSidebarUser(user);
        authGate?.classList.add('hidden');
        content?.classList.remove('hidden');

        const canCreate = user.role === 'customer' || user.role === 'admin';
        newTicketBtn?.classList.toggle('hidden', !canCreate);
        assigneeSelect?.classList.toggle('hidden', user.role === 'customer');
        if (user.role !== 'customer') {
            listenForActivity(`organizations.${user.organization_id}.staff`, () => showActivityNotice(() => loadTickets()));
        }

        await loadTickets(false);

        // Allow Help Assistant "Open a support ticket" link to open and safely prefill the modal.
        const params = new URLSearchParams(window.location.search);
        if (canCreate && params.get('new_ticket') === '1') {
            openCreateModal();
            const prefillTitle = params.get('title');
            const prefillDesc = params.get('description');
            const titleEl = document.getElementById('create-title');
            const descEl = document.getElementById('create-description');
            if (titleEl && prefillTitle) titleEl.value = prefillTitle.slice(0, 255);
            if (descEl && prefillDesc) descEl.value = prefillDesc.slice(0, 5000);
        }
    } catch (error) {
        const msg = error instanceof ApiError ? error.message : t('session_error');
        if (errorText) errorText.textContent = msg;
        errorBanner?.classList.remove('hidden');
        showToast(msg, 'error');
    }
}
