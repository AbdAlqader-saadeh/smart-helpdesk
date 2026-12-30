import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { cloneIcon, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

export async function initAssistantPage() {
    const authGate = document.getElementById('assistant-auth-gate');
    const content = document.getElementById('assistant-content');
    const messagesWrap = document.getElementById('assistant-messages');
    const emptyState = document.getElementById('assistant-empty');
    const form = document.getElementById('assistant-form');
    const input = document.getElementById('assistant-question-input');
    const sendBtn = document.getElementById('assistant-send-btn');
    const errorEl = document.getElementById('assistant-error');

    let currentUser = null;

    const scrollToBottom = () => {
        if (messagesWrap) {
            messagesWrap.scrollTop = messagesWrap.scrollHeight;
        }
    };

    const appendUserMessage = (question) => {
        emptyState?.classList.add('hidden');
        const bubble = el('div', { className: 'flex justify-end' }, [
            el('div', {
                dir: 'auto',
                className: 'max-w-[85%] rounded-2xl bg-primary text-primary-content px-4 py-2.5 text-sm leading-relaxed whitespace-pre-wrap break-words',
                text: question,
            }),
        ]);
        messagesWrap?.appendChild(bubble);
        scrollToBottom();
    };

    const appendSkeleton = () => {
        const node = el('div', { className: 'flex justify-start' }, [
            el('div', { className: 'w-full max-w-md rounded-2xl border saas-border bg-base-200 p-4 space-y-2' }, [
                el('div', { className: 'skeleton h-3.5 w-3/4' }),
                el('div', { className: 'skeleton h-3.5 w-5/6' }),
                el('div', { className: 'skeleton h-3.5 w-1/2' }),
            ]),
        ]);
        messagesWrap?.appendChild(node);
        scrollToBottom();
        return node;
    };

    const appendAssistantMessage = (result, originalQuestion) => {
        const children = [
            el('p', {
                dir: 'auto',
                className: 'text-sm leading-relaxed whitespace-pre-wrap break-words text-base-content',
                text: result.answer || '',
            }),
        ];

        const citations = Array.isArray(result.citations) ? result.citations : [];
        if (citations.length > 0) {
            children.push(
                el('div', { className: 'pt-2.5 mt-2.5 border-t saas-border space-y-1.5' }, [
                    el('p', {
                        className: 'text-[11px] font-medium uppercase tracking-wider text-base-content/55',
                        text: t('assistant_sources'),
                    }),
                    el(
                        'div',
                        { className: 'flex flex-wrap gap-1.5' },
                        citations.map((cite) =>
                            el(
                                'span',
                                {
                                    dir: 'auto',
                                    className: 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-primary/10 text-primary border border-primary/20',
                                },
                                [cloneIcon('info'), cite.title || '']
                            )
                        )
                    ),
                ])
            );
        }

        const canOpenTicket = currentUser && (currentUser.role === 'customer' || currentUser.role === 'admin');
        if (result.offer_ticket && canOpenTicket) {
            const params = new URLSearchParams({
                new_ticket: '1',
                title: String(originalQuestion || '').slice(0, 120),
                description: String(originalQuestion || '').slice(0, 1000),
            });

            children.push(
                el('div', { className: 'pt-3 mt-2 border-t saas-border' }, [
                    el(
                        'a',
                        {
                            href: `/dashboard?${params.toString()}`,
                            className: 'btn btn-primary btn-sm',
                        },
                        [cloneIcon('arrow-right'), t('assistant_open_ticket')]
                    ),
                ])
            );
        }

        const bubble = el('div', { className: 'flex justify-start' }, [
            el('div', { className: 'max-w-[90%] sm:max-w-[82%] ai-card px-4 py-3.5' }, children),
        ]);
        messagesWrap?.appendChild(bubble);
        scrollToBottom();
    };

    const askQuestion = async (rawQuestion) => {
        const question = String(rawQuestion || '').trim();
        if (errorEl) {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
        }

        if (question.length < 3) {
            if (errorEl) {
                errorEl.textContent = t('assistant_empty_question');
                errorEl.classList.remove('hidden');
            }
            return;
        }

        appendUserMessage(question);
        if (input) input.value = '';

        const skeletonNode = appendSkeleton();
        if (sendBtn) {
            sendBtn.disabled = true;
            sendBtn.textContent = t('assistant_thinking');
        }

        try {
            const response = await apiRequest('/api/assistant/ask', {
                method: 'POST',
                body: { question },
            });
            skeletonNode.remove();
            if (response?.data) {
                appendAssistantMessage(response.data, question);
            }
        } catch (error) {
            skeletonNode.remove();
            const message =
                error instanceof ApiError && error.status === 429
                    ? t('assistant_rate_limited')
                    : error instanceof ApiError
                      ? error.message
                      : t('err_generic');

            if (errorEl) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            }
            showToast(message, 'error');
        } finally {
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.textContent = t('assistant_send');
            }
            input?.focus();
        }
    };

    document.querySelectorAll('[data-starter-question]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const q = btn.dataset.starterQuestion || '';
            if (q && !sendBtn?.disabled) {
                askQuestion(q);
            }
        });
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        askQuestion(input?.value || '');
    });

    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            askQuestion(input.value);
        }
    });

    try {
        currentUser = await fetchCurrentUser();
        renderSidebarUser(currentUser);
        if (!currentUser) {
            authGate?.classList.remove('hidden');
            return;
        }
        content?.classList.remove('hidden');
    } catch {
        authGate?.classList.remove('hidden');
    }
}
