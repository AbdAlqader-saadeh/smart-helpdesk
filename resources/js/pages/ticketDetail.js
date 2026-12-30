import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { createPriorityBadge, createSentimentBadge, createStatusBadge } from '../lib/badges';
import { CATEGORIES, translateCategory } from '../lib/category';
import { clear, cloneIcon, el, formatFullDate } from '../lib/dom';
import { t, translatePriority, translateRole, translateStatus } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

export async function initTicketDetailPage() {
    const ticketId = document.body.dataset.ticketId;

    const authGate = document.getElementById('detail-auth-gate');
    const errorCard = document.getElementById('detail-error-card');
    const errorTitle = document.getElementById('detail-error-title');
    const errorMsg = document.getElementById('detail-error-message');
    const retryBtn = document.getElementById('detail-retry-btn');
    const skeleton = document.getElementById('detail-skeleton');
    const content = document.getElementById('detail-content');

    const titleEl = document.getElementById('detail-title');
    const idLabel = document.getElementById('detail-id-label');
    const statusBadgeWrap = document.getElementById('detail-status-badge');
    const priorityBadgeWrap = document.getElementById('detail-priority-badge');
    const sentimentBadgeWrap = document.getElementById('detail-sentiment-badge');
    const categoryBadge = document.getElementById('detail-category-badge');
    const metaEl = document.getElementById('detail-meta');
    const timelineEl = document.getElementById('detail-timeline');

    const repliesLoading = document.getElementById('replies-loading');
    const repliesError = document.getElementById('replies-error');
    const repliesErrorText = document.getElementById('replies-error-text');
    const repliesRetryBtn = document.getElementById('replies-retry-btn');
    const repliesPagination = document.getElementById('replies-pagination');
    const repliesPrevBtn = document.getElementById('replies-prev-btn');
    const repliesNextBtn = document.getElementById('replies-next-btn');
    const repliesPageInfo = document.getElementById('replies-page-info');

    const summarizeBtn = document.getElementById('summarize-ticket-btn');
    const summarizeBtnLabel = document.getElementById('summarize-ticket-btn-label');
    const summarySection = document.getElementById('ai-summary-section');
    const summaryBadge = document.getElementById('ai-summary-badge');
    const summaryMeta = document.getElementById('ai-summary-meta');
    const summaryLoading = document.getElementById('ai-summary-loading');
    const summaryError = document.getElementById('ai-summary-error');
    const summaryErrorText = document.getElementById('ai-summary-error-text');
    const summaryRetryBtn = document.getElementById('ai-summary-retry-btn');
    const summaryBody = document.getElementById('ai-summary-body');
    const summaryProblem = document.getElementById('ai-summary-problem');
    const summaryTried = document.getElementById('ai-summary-tried');
    const summaryNext = document.getElementById('ai-summary-next');

    const aiSection = document.getElementById('ai-suggestion-section');
    const aiText = document.getElementById('ai-suggestion-text');
    const aiPending = document.getElementById('ai-suggestion-pending');
    const aiActions = document.getElementById('ai-suggestion-actions');
    const useSuggestionBtn = document.getElementById('use-suggestion-btn');
    const copySuggestionBtn = document.getElementById('copy-suggestion-btn');

    const replyForm = document.getElementById('reply-form');
    const replyError = document.getElementById('reply-error');
    const sendReplyBtn = document.getElementById('send-reply-btn');
    const draftInput = document.getElementById('reply-draft-input');
    const internalNote = document.getElementById('internal-note');
    const clearDraftBtn = document.getElementById('clear-draft-btn');
    const copyDraftBtn = document.getElementById('copy-draft-btn');

    const deleteReplyModal = document.getElementById('delete-reply-modal');
    const cancelDeleteReplyBtn = document.getElementById('cancel-delete-reply-btn');
    const confirmDeleteReplyBtn = document.getElementById('confirm-delete-reply-btn');

    const updateForm = document.getElementById('update-ticket-form');
    const updateError = document.getElementById('update-ticket-error');
    const saveBtn = document.getElementById('save-ticket-btn');
    const deleteBtn = document.getElementById('delete-ticket-btn');
    const deleteModal = document.getElementById('delete-ticket-modal');
    const cancelDeleteBtn = document.getElementById('cancel-delete-btn');
    const confirmDeleteBtn = document.getElementById('confirm-delete-btn');

    const similarSection = document.getElementById('similar-tickets-section');
    const similarLoading = document.getElementById('similar-loading');
    const similarEmpty = document.getElementById('similar-empty');
    const similarError = document.getElementById('similar-error');
    const similarList = document.getElementById('similar-list');

    const editGroups = {
        title: document.getElementById('edit-title-group'),
        description: document.getElementById('edit-description-group'),
        category: document.getElementById('edit-category-group'),
        status: document.getElementById('edit-status-group'),
        priority: document.getElementById('edit-priority-group'),
        suggested_reply: document.getElementById('edit-suggested-group'),
    };

    const inputs = {
        title: document.getElementById('edit-title'),
        description: document.getElementById('edit-description'),
        category: document.getElementById('edit-category'),
        status: document.getElementById('edit-status'),
        priority: document.getElementById('edit-priority'),
        suggested_reply: document.getElementById('edit-suggested-reply'),
    };

    let currentUser = null;
    let currentTicket = null;
    let currentReplies = [];
    let repliesPage = 1;
    let repliesLastPage = 1;
    let pendingDeleteReplyId = null;

    const isStaffUser = () => currentUser?.role === 'agent' || currentUser?.role === 'admin';
    const isAdminUser = () => currentUser?.role === 'admin';

    const copyText = async (text) => {
        if (!navigator.clipboard || !window.isSecureContext) {
            return false;
        }
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            return false;
        }
    };

    const buildRolePill = (role) => {
        const tone =
            role === 'admin'
                ? 'bg-primary/15 text-primary border-primary/25'
                : role === 'agent'
                  ? 'bg-info/15 text-info border-info/25'
                  : 'bg-base-300 text-base-content/75 border-base-300';
        return el('span', {
            className: `px-2 py-0.5 rounded-full text-[11px] font-medium border ${tone}`,
            text: translateRole(role),
        });
    };

    const buildTimelineNode = ({ iconName, toneClass, title, time, body, badges = [], actionNode = null, isLast = false }) => {
        const icon = cloneIcon(iconName);
        return el('li', { className: 'relative ps-9' }, [
            !isLast
                ? el('span', {
                      className: 'absolute start-[13px] top-8 bottom-[-24px] w-px bg-base-300',
                      'aria-hidden': 'true',
                  })
                : null,
            el(
                'span',
                {
                    className: `absolute start-0 top-0.5 w-7 h-7 rounded-full border saas-border flex items-center justify-center ${toneClass}`,
                    'aria-hidden': 'true',
                },
                icon
            ),
            el('div', { className: 'space-y-1.5' }, [
                el('div', { className: 'flex flex-wrap items-center justify-between gap-2' }, [
                    el('div', { className: 'flex flex-wrap items-center gap-2 min-w-0' }, [
                        el('p', { dir: 'auto', className: 'text-sm font-medium text-base-content', text: title }),
                        ...badges,
                    ]),
                    el('div', { className: 'flex items-center gap-2 shrink-0' }, [
                        time ? el('time', { className: 'text-xs text-base-content/50 tabular-nums', text: time }) : null,
                        actionNode,
                    ]),
                ]),
                body
                    ? el('p', {
                          dir: 'auto',
                          className: 'text-sm text-base-content/80 leading-relaxed whitespace-pre-wrap break-words',
                          text: body,
                      })
                    : null,
            ]),
        ]);
    };

    const renderTimeline = (ticket) => {
        clear(timelineEl);
        if (!ticket) {
            return;
        }

        const nodes = [
            {
                iconName: 'user',
                toneClass: 'bg-base-200 text-base-content/75',
                title: t('timeline_submitted'),
                time: formatFullDate(ticket.created_at),
                body: ticket.description || '',
            },
            {
                iconName: 'sparkles',
                toneClass: 'bg-primary/10 text-primary border-primary/25',
                title: ticket.category ? t('timeline_ai_done') : t('timeline_ai_queued'),
                time: '',
                badges: ticket.category
                    ? [
                          el('span', { dir: 'auto', className: 'px-2 py-0.5 rounded-full text-xs bg-base-300 text-base-content/80', text: translateCategory(ticket.category) }),
                          createPriorityBadge(ticket.priority),
                      ]
                    : [],
                body: t(ticket.category ? 'timeline_ai_done_body' : 'timeline_ai_queued_body'),
            },
        ];

        for (const reply of currentReplies) {
            const role = reply.author?.role || 'customer';
            const authorName = reply.is_automated ? t('ai_assistant') : reply.author?.name || t('unknown');
            const isStaffAuthor = role === 'agent' || role === 'admin';
            const deleteAction = isAdminUser()
                ? el('button', {
                      type: 'button',
                      className: 'btn btn-ghost btn-xs text-error hover:bg-error/10',
                      'aria-label': t('delete_reply_aria', { author: authorName }),
                      text: t('delete_reply_btn'),
                      onClick: () => {
                          pendingDeleteReplyId = reply.id;
                          deleteReplyModal?.showModal();
                      },
                  })
                : null;

            nodes.push({
                iconName: 'user',
                toneClass: isStaffAuthor || reply.is_automated ? 'bg-primary/10 text-primary border-primary/25' : 'bg-base-200 text-base-content/75',
                title: authorName,
                time: formatFullDate(reply.created_at),
                badges: [
                    reply.is_automated ? el('span', { className: 'badge badge-info badge-sm', text: t('automated_reply') }) : buildRolePill(role),
                    reply.is_internal ? el('span', { className: 'badge badge-warning badge-sm', text: t('internal_note') }) : null,
                ].filter(Boolean),
                body: reply.body || '',
                actionNode: deleteAction,
            });
        }

        if (currentReplies.length === 0) {
            nodes.push({
                iconName: 'info',
                toneClass: 'bg-base-200 text-base-content/55',
                title: t('replies_empty'),
                time: '',
                body: '',
            });
        }

        const wasUpdated = ticket.updated_at && ticket.created_at && ticket.updated_at !== ticket.created_at;
        if (wasUpdated && currentReplies.length === 0) {
            nodes.push({
                iconName: 'clock',
                toneClass: 'bg-base-200 text-base-content/75',
                title: t('timeline_latest_update'),
                time: formatFullDate(ticket.updated_at),
                badges: [createStatusBadge(ticket.status), createPriorityBadge(ticket.priority)],
                body: t('timeline_latest_body', {
                    status: translateStatus(ticket.status),
                    priority: translatePriority(ticket.priority),
                }),
            });
        }

        nodes.forEach((item, idx) => {
            timelineEl?.appendChild(buildTimelineNode({ ...item, isLast: idx === nodes.length - 1 }));
        });
    };

    const resetSummaryCard = (hint = '') => {
        if (!summarySection || summarySection.classList.contains('hidden')) {
            return;
        }
        summaryBody?.classList.add('hidden');
        summaryLoading?.classList.add('hidden');
        summaryError?.classList.add('hidden');
        summaryBadge?.classList.add('hidden');
        if (summaryMeta) {
            if (hint) {
                summaryMeta.textContent = hint;
                summaryMeta.classList.remove('hidden');
            } else {
                summaryMeta.textContent = '';
                summaryMeta.classList.add('hidden');
            }
        }
    };

    const configureRoleFields = (role) => {
        const isStaff = role === 'agent' || role === 'admin';
        const isAdmin = role === 'admin';
        const isCustomer = role === 'customer';

        editGroups.title?.classList.toggle('hidden', !(isCustomer || isAdmin));
        editGroups.description?.classList.toggle('hidden', !(isCustomer || isAdmin));
        editGroups.category?.classList.toggle('hidden', !(isCustomer || isAdmin));
        editGroups.status?.classList.toggle('hidden', !isStaff);
        editGroups.priority?.classList.toggle('hidden', !isStaff);
        editGroups.suggested_reply?.classList.toggle('hidden', !isAdmin);

        summarizeBtn?.classList.toggle('hidden', !isStaff);
        deleteBtn?.classList.toggle('hidden', !isAdmin);
        aiSection?.classList.toggle('hidden', !isStaff);
        similarSection?.classList.toggle('hidden', !isStaff);
        if (!isStaff) {
            summarySection?.classList.add('hidden');
        }
    };

    const renderTicket = (ticket) => {
        currentTicket = ticket;
        const isStaff = isStaffUser();

        document.title = t('detail_doc_title', { id: ticket.id });
        if (idLabel) idLabel.textContent = `#${ticket.id}`;
        if (titleEl) {
            titleEl.setAttribute('dir', 'auto');
            titleEl.textContent = ticket.title || t('untitled_ticket');
        }
        if (metaEl) {
            metaEl.textContent = t('detail_meta', {
                created: formatFullDate(ticket.created_at),
                updated: formatFullDate(ticket.updated_at),
            });
        }

        clear(statusBadgeWrap);
        statusBadgeWrap?.appendChild(createStatusBadge(ticket.status));
        clear(priorityBadgeWrap);
        priorityBadgeWrap?.appendChild(createPriorityBadge(ticket.priority));

        clear(sentimentBadgeWrap);
        const sentimentBadge = isStaff && ticket.sentiment ? createSentimentBadge(ticket.sentiment) : null;
        if (sentimentBadgeWrap) {
            if (sentimentBadge) {
                sentimentBadgeWrap.appendChild(sentimentBadge);
                sentimentBadgeWrap.classList.remove('hidden');
            } else {
                sentimentBadgeWrap.classList.add('hidden');
            }
        }

        if (categoryBadge) {
            if (ticket.category) {
                categoryBadge.setAttribute('dir', 'auto');
                categoryBadge.textContent = translateCategory(ticket.category);
                categoryBadge.classList.remove('hidden');
            } else {
                categoryBadge.classList.add('hidden');
            }
        }

        if (inputs.title) inputs.title.value = ticket.title || '';
        if (inputs.description) inputs.description.value = ticket.description || '';
        if (inputs.category) inputs.category.value = ticket.category || '';
        if (inputs.status) inputs.status.value = ticket.status || 'open';
        if (inputs.priority) inputs.priority.value = ticket.priority || 'medium';
        if (inputs.suggested_reply) inputs.suggested_reply.value = ticket.suggested_reply || '';

        renderTimeline(ticket);
        configureRoleFields(currentUser?.role);

        if (isStaff) {
            const hasReply = typeof ticket.suggested_reply === 'string' && ticket.suggested_reply.trim() !== '';
            if (aiText) {
                aiText.textContent = hasReply ? ticket.suggested_reply : '';
                aiText.classList.toggle('hidden', !hasReply);
            }
            aiPending?.classList.toggle('hidden', hasReply);
            aiActions?.classList.toggle('hidden', !hasReply);
        }

        skeleton?.classList.add('hidden');
        errorCard?.classList.add('hidden');
        content?.classList.remove('hidden');
    };

    const updateRepliesPagination = () => {
        if (!repliesPagination) {
            return;
        }
        const show = repliesLastPage > 1;
        repliesPagination.classList.toggle('hidden', !show);
        if (show) {
            if (repliesPageInfo) {
                repliesPageInfo.textContent = t('replies_page_label', {
                    page: repliesPage,
                    last: repliesLastPage,
                });
            }
            if (repliesPrevBtn) repliesPrevBtn.disabled = repliesPage <= 1;
            if (repliesNextBtn) repliesNextBtn.disabled = repliesPage >= repliesLastPage;
        }
    };

    const loadReplies = async (page = 1) => {
        repliesLoading?.classList.remove('hidden');
        repliesError?.classList.add('hidden');

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}/replies?page=${page}`);
            currentReplies = Array.isArray(response?.data) ? response.data : [];
            repliesPage = Number(response?.meta?.current_page || page);
            repliesLastPage = Number(response?.meta?.last_page || 1);
            renderTimeline(currentTicket);
            updateRepliesPagination();
        } catch (error) {
            if (repliesErrorText) {
                repliesErrorText.textContent = error instanceof ApiError ? error.message : t('replies_load_failed');
            }
            repliesError?.classList.remove('hidden');
        } finally {
            repliesLoading?.classList.add('hidden');
        }
    };

    const requestSummary = async () => {
        if (!isStaffUser() || !summarizeBtn) {
            return;
        }

        summarySection?.classList.remove('hidden');
        summaryLoading?.classList.remove('hidden');
        summaryError?.classList.add('hidden');
        summaryBody?.classList.add('hidden');
        summaryBadge?.classList.add('hidden');
        summaryMeta?.classList.add('hidden');

        summarizeBtn.disabled = true;
        if (summarizeBtnLabel) summarizeBtnLabel.textContent = t('summarizing');

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}/summarize`, { method: 'POST' });
            const data = response?.data;
            if (!data || typeof data.problem !== 'string') {
                throw new ApiError(500, t('summary_failed'));
            }

            if (summaryProblem) summaryProblem.textContent = data.problem || '—';
            if (summaryTried) summaryTried.textContent = data.what_was_tried || '—';
            if (summaryNext) summaryNext.textContent = data.next_step || '—';

            if (summaryBadge) {
                summaryBadge.textContent = data.cached ? t('summary_cached') : t('summary_fresh');
                summaryBadge.classList.remove('hidden');
            }
            if (summaryMeta && data.generated_at) {
                summaryMeta.textContent = t('summary_generated', { time: formatFullDate(data.generated_at) });
                summaryMeta.classList.remove('hidden');
            }

            summaryBody?.classList.remove('hidden');
            summarySection?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            const message =
                error instanceof ApiError && error.status === 429
                    ? t('summary_rate_limited')
                    : error instanceof ApiError
                      ? error.message
                      : t('summary_failed');
            if (summaryErrorText) summaryErrorText.textContent = message;
            summaryError?.classList.remove('hidden');
            showToast(message, 'error');
        } finally {
            summaryLoading?.classList.add('hidden');
            summarizeBtn.disabled = false;
            if (summarizeBtnLabel) summarizeBtnLabel.textContent = t('summarize_btn');
        }
    };

    const loadSimilarTickets = async () => {
        if (!isStaffUser()) {
            return;
        }

        similarLoading?.classList.remove('hidden');
        similarEmpty?.classList.add('hidden');
        similarError?.classList.add('hidden');
        similarList?.classList.add('hidden');
        clear(similarList);

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}/similar`);
            const items = Array.isArray(response?.data) ? response.data : [];

            similarLoading?.classList.add('hidden');

            if (items.length === 0) {
                similarEmpty?.classList.remove('hidden');
                return;
            }

            for (const item of items) {
                const pct = Math.max(0, Math.min(100, Math.round(Number(item.similarity || 0) * 100)));
                similarList?.appendChild(
                    el('li', {}, [
                        el(
                            'a',
                            {
                                href: `/tickets/${item.id}`,
                                className: 'block p-3 rounded-lg border saas-border hover:border-primary/45 hover:bg-base-200 transition-colors duration-150 space-y-1.5',
                            },
                            [
                                el('div', { className: 'flex items-center justify-between gap-2' }, [
                                    el('span', { className: 'text-xs font-mono text-base-content/55 tabular-nums ltr-isolate', text: `#${item.id}` }),
                                    el('span', {
                                        className: 'px-2 py-0.5 rounded-full text-[11px] font-medium bg-primary/10 text-primary tabular-nums',
                                        text: t('match_percent', { pct }),
                                    }),
                                ]),
                                el('p', {
                                    dir: 'auto',
                                    className: 'text-xs font-medium text-base-content truncate',
                                    text: item.title || t('untitled_ticket'),
                                }),
                                el('div', { className: 'flex items-center gap-1.5 flex-wrap' }, [
                                    createStatusBadge(item.status),
                                    createPriorityBadge(item.priority),
                                ]),
                            ]
                        ),
                    ])
                );
            }

            similarList?.classList.remove('hidden');
        } catch (error) {
            similarLoading?.classList.add('hidden');
            if (similarError) {
                similarError.textContent = error instanceof ApiError ? error.message : t('similar_error');
                similarError.classList.remove('hidden');
            }
        }
    };

    const loadTicket = async () => {
        skeleton?.classList.remove('hidden');
        content?.classList.add('hidden');
        errorCard?.classList.add('hidden');

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}`);
            if (!response?.data) {
                throw new ApiError(404, t('error_not_found'));
            }
            renderTicket(response.data);
            await Promise.all([loadReplies(1), loadSimilarTickets()]);
        } catch (error) {
            skeleton?.classList.add('hidden');
            if (error instanceof ApiError && error.status === 401) {
                authGate?.classList.remove('hidden');
                return;
            }
            const title =
                error instanceof ApiError && error.status === 403
                    ? t('error_access_denied')
                    : error instanceof ApiError && error.status === 404
                      ? t('error_not_found')
                      : t('error_load_ticket');
            if (errorTitle) errorTitle.textContent = title;
            if (errorMsg) errorMsg.textContent = error instanceof ApiError ? error.message : t('error_generic_retry');
            errorCard?.classList.remove('hidden');
            showToast(error instanceof ApiError ? error.message : t('error_load_ticket'), 'error');
        }
    };

    summarizeBtn?.addEventListener('click', requestSummary);
    summaryRetryBtn?.addEventListener('click', requestSummary);
    repliesRetryBtn?.addEventListener('click', () => loadReplies(repliesPage));
    repliesPrevBtn?.addEventListener('click', () => {
        if (repliesPage > 1) loadReplies(repliesPage - 1);
    });
    repliesNextBtn?.addEventListener('click', () => {
        if (repliesPage < repliesLastPage) loadReplies(repliesPage + 1);
    });

    replyForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!draftInput || !sendReplyBtn) return;

        const body = draftInput.value.trim();
        if (replyError) {
            replyError.classList.add('hidden');
            replyError.textContent = '';
        }

        if (!body) {
            if (replyError) {
                replyError.textContent = t('reply_empty_error');
                replyError.classList.remove('hidden');
            }
            draftInput.focus();
            return;
        }

        sendReplyBtn.disabled = true;
        sendReplyBtn.textContent = t('reply_sending');

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}/replies`, {
                method: 'POST',
                body: internalNote?.checked ? { body, is_internal: true } : { body },
            });
            draftInput.value = '';
            if (internalNote) internalNote.checked = false;

            if (response?.data) {
                if (repliesPage === repliesLastPage && currentReplies.length < 50) {
                    currentReplies.push(response.data);
                    renderTimeline(currentTicket);
                } else {
                    await loadReplies(repliesLastPage);
                }
            } else {
                await loadReplies(repliesLastPage);
            }

            resetSummaryCard(t('summary_outdated'));
            showToast(t('reply_sent'), 'success');
        } catch (error) {
            const msg = error instanceof ApiError ? error.message : t('reply_send_failed');
            if (replyError) {
                replyError.textContent = msg;
                replyError.classList.remove('hidden');
            }
            showToast(msg, 'error');
        } finally {
            sendReplyBtn.disabled = false;
            sendReplyBtn.textContent = t('send_reply');
        }
    });

    draftInput?.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            event.preventDefault();
            replyForm?.requestSubmit();
        }
    });

    cancelDeleteReplyBtn?.addEventListener('click', () => {
        pendingDeleteReplyId = null;
        deleteReplyModal?.close();
    });

    confirmDeleteReplyBtn?.addEventListener('click', async () => {
        if (!pendingDeleteReplyId || !confirmDeleteReplyBtn) return;

        const targetId = pendingDeleteReplyId;
        confirmDeleteReplyBtn.disabled = true;
        confirmDeleteReplyBtn.textContent = t('deleting');

        try {
            await apiRequest(`/api/tickets/${ticketId}/replies/${targetId}`, { method: 'DELETE' });
            deleteReplyModal?.close();
            pendingDeleteReplyId = null;
            currentReplies = currentReplies.filter((reply) => reply.id !== targetId);
            if (currentReplies.length === 0 && repliesPage > 1) {
                await loadReplies(repliesPage - 1);
            } else {
                renderTimeline(currentTicket);
            }
            resetSummaryCard(t('summary_outdated'));
            showToast(t('reply_deleted'), 'success');
        } catch (error) {
            deleteReplyModal?.close();
            showToast(error instanceof ApiError ? error.message : t('reply_delete_failed'), 'error');
        } finally {
            confirmDeleteReplyBtn.disabled = false;
            confirmDeleteReplyBtn.textContent = t('delete_reply_confirm');
        }
    });

    useSuggestionBtn?.addEventListener('click', async () => {
        const text = currentTicket?.suggested_reply;
        if (!text || !draftInput) return;

        draftInput.value = text;
        draftInput.focus();
        draftInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const copied = await copyText(text);
        showToast(t(copied ? 'suggestion_inserted_copied' : 'suggestion_inserted'), 'success');
    });

    copySuggestionBtn?.addEventListener('click', async () => {
        const text = currentTicket?.suggested_reply;
        if (!text) return;
        const copied = await copyText(text);
        showToast(t(copied ? 'suggestion_copied' : 'copy_manual'), copied ? 'success' : 'info');
    });

    copyDraftBtn?.addEventListener('click', async () => {
        const text = draftInput?.value.trim() || '';
        if (!text) {
            showToast(t('draft_empty'), 'info');
            return;
        }
        const copied = await copyText(text);
        showToast(t(copied ? 'draft_copied' : 'copy_manual'), copied ? 'success' : 'info');
    });

    clearDraftBtn?.addEventListener('click', () => {
        if (draftInput) {
            draftInput.value = '';
            draftInput.focus();
        }
        if (replyError) {
            replyError.classList.add('hidden');
            replyError.textContent = '';
        }
        showToast(t('draft_cleared'), 'info');
    });

    const clearEditErrors = () => {
        if (updateError) {
            updateError.classList.add('hidden');
            updateError.textContent = '';
        }
        document.querySelectorAll('[data-edit-error]').forEach((node) => {
            node.classList.add('hidden');
            node.textContent = '';
        });
    };

    updateForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!currentUser || !saveBtn) return;

        clearEditErrors();
        const role = currentUser.role;
        let payload = {};

        if (role === 'admin') {
            payload = {
                title: inputs.title?.value.trim() || '',
                description: inputs.description?.value.trim() || '',
                category: inputs.category?.value.trim() || null,
                status: inputs.status?.value || 'open',
                priority: inputs.priority?.value || 'medium',
                suggested_reply: inputs.suggested_reply?.value.trim() || null,
            };
        } else if (role === 'agent') {
            payload = {
                status: inputs.status?.value || 'open',
                priority: inputs.priority?.value || 'medium',
            };
        } else {
            payload = {
                title: inputs.title?.value.trim() || '',
                description: inputs.description?.value.trim() || '',
                category: inputs.category?.value.trim() || null,
            };
        }

        // An unmapped old category is not in the list: leave it alone unless another is picked.
        if (payload.category === null && currentTicket?.category && !CATEGORIES.includes(currentTicket.category)) {
            delete payload.category;
        }

        saveBtn.disabled = true;
        saveBtn.textContent = t('saving');

        try {
            const response = await apiRequest(`/api/tickets/${ticketId}`, { method: 'PATCH', body: payload });
            if (response?.data) {
                renderTicket(response.data);
            }
            showToast(t('ticket_updated'), 'success');
        } catch (error) {
            const msg = error instanceof ApiError ? error.message : t('update_failed');
            if (updateError) {
                updateError.textContent = msg;
                updateError.classList.remove('hidden');
            }
            if (error instanceof ApiError && error.errors) {
                for (const [field, messages] of Object.entries(error.errors)) {
                    const target = document.querySelector(`[data-edit-error="${field}"]`);
                    if (target && Array.isArray(messages) && messages.length > 0) {
                        target.textContent = String(messages[0]);
                        target.classList.remove('hidden');
                    }
                }
            }
            showToast(msg, 'error');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = t('save_changes');
        }
    });

    deleteBtn?.addEventListener('click', () => deleteModal?.showModal());
    cancelDeleteBtn?.addEventListener('click', () => deleteModal?.close());
    confirmDeleteBtn?.addEventListener('click', async () => {
        if (!confirmDeleteBtn) return;
        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.textContent = t('deleting');

        try {
            await apiRequest(`/api/tickets/${ticketId}`, { method: 'DELETE' });
            deleteModal?.close();
            showToast(t('ticket_deleted', { id: ticketId }), 'success');
            window.setTimeout(() => {
                window.location.href = '/dashboard';
            }, 350);
        } catch (error) {
            deleteModal?.close();
            showToast(error instanceof ApiError ? error.message : t('delete_failed'), 'error');
        } finally {
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.textContent = t('delete_ticket_confirm');
        }
    });

    retryBtn?.addEventListener('click', loadTicket);

    try {
        currentUser = await fetchCurrentUser();
        renderSidebarUser(currentUser);
        if (!currentUser) {
            skeleton?.classList.add('hidden');
            authGate?.classList.remove('hidden');
            return;
        }
        await loadTicket();
    } catch (error) {
        skeleton?.classList.add('hidden');
        if (errorMsg) errorMsg.textContent = error instanceof ApiError ? error.message : t('session_error');
        errorCard?.classList.remove('hidden');
    }
}
