import { ApiError, apiRequest, fetchCurrentUser } from '../lib/api';
import { clear, el } from '../lib/dom';
import { t } from '../lib/i18n';
import { renderSidebarUser } from '../lib/sidebar';
import { showToast } from '../lib/toast';

export async function initKnowledgeBasePage() {
    const gate = document.getElementById('kb-auth-gate');
    const gateSignIn = document.getElementById('kb-gate-signin');
    const content = document.getElementById('kb-content');
    const errorBanner = document.getElementById('kb-error');
    const newBtn = document.getElementById('kb-new-btn');
    const emptyNewBtn = document.getElementById('kb-empty-new-btn');
    const tableBody = document.getElementById('kb-table-body');
    const emptyState = document.getElementById('kb-empty');

    const modal = document.getElementById('kb-modal');
    const modalTitle = document.getElementById('kb-modal-title');
    const modalClose = document.getElementById('kb-modal-close');
    const cancelBtn = document.getElementById('kb-cancel-btn');
    const form = document.getElementById('kb-form');
    const formError = document.getElementById('kb-form-error');
    const submitBtn = document.getElementById('kb-submit-btn');

    const titleInput = document.getElementById('kb-title');
    const localeInput = document.getElementById('kb-locale');
    const bodyInput = document.getElementById('kb-body');
    const publishedInput = document.getElementById('kb-published');

    const deleteModal = document.getElementById('kb-delete-modal');
    const cancelDeleteBtn = document.getElementById('kb-cancel-delete-btn');
    const confirmDeleteBtn = document.getElementById('kb-confirm-delete-btn');

    let editingId = null;
    let deletingId = null;

    const clearFormErrors = () => {
        if (formError) {
            formError.classList.add('hidden');
            formError.textContent = '';
        }
        document.querySelectorAll('[data-kb-error]').forEach((node) => {
            node.classList.add('hidden');
            node.textContent = '';
        });
    };

    const openCreateModal = () => {
        editingId = null;
        clearFormErrors();
        form?.reset();
        if (localeInput) localeInput.value = document.documentElement.getAttribute('lang') === 'ar' ? 'ar' : 'en';
        if (publishedInput) publishedInput.checked = true;
        if (modalTitle) modalTitle.textContent = t('kb_modal_create');
        modal?.showModal();
        titleInput?.focus();
    };

    const openEditModal = (article) => {
        editingId = article.id;
        clearFormErrors();
        if (titleInput) titleInput.value = article.title || '';
        if (localeInput) localeInput.value = article.locale || 'en';
        if (bodyInput) bodyInput.value = article.body || '';
        if (publishedInput) publishedInput.checked = Boolean(article.is_published);
        if (modalTitle) modalTitle.textContent = t('kb_modal_edit');
        modal?.showModal();
        titleInput?.focus();
    };

    const renderArticles = (articles) => {
        clear(tableBody);

        if (!articles || articles.length === 0) {
            emptyState?.classList.remove('hidden');
            return;
        }
        emptyState?.classList.add('hidden');

        for (const article of articles) {
            const totalChunks = Number(article.chunks_count ?? 0);
            const embeddedChunks = Number(article.embedded_chunks_count ?? 0);
            const chunkLabel = totalChunks > 0
                ? t('kb_chunks_status', { embedded: embeddedChunks, total: totalChunks })
                : t('kb_chunks_pending');

            tableBody?.appendChild(
                el('tr', { className: 'saas-row' }, [
                    el('td', { className: 'py-3.5 px-4 max-w-md' }, [
                        el('p', { dir: 'auto', className: 'font-medium text-base-content truncate', text: article.title }),
                        el('p', { dir: 'auto', className: 'text-xs text-base-content/60 truncate mt-0.5', text: article.body }),
                    ]),
                    el('td', { className: 'py-3.5 px-4 whitespace-nowrap' }, [
                        el('span', {
                            className: 'px-2 py-0.5 rounded-md text-xs font-medium bg-base-300 text-base-content/80 uppercase ltr-isolate',
                            text: String(article.locale || 'en').toUpperCase(),
                        }),
                    ]),
                    el('td', { className: 'py-3.5 px-4 whitespace-nowrap' }, [
                        el('span', {
                            className: `status-pill ${article.is_published ? 'badge-status-resolved' : 'badge-status-closed'}`,
                        }, [
                            el('span', { className: 'pill-dot', 'aria-hidden': 'true' }),
                            t(article.is_published ? 'kb_published' : 'kb_draft'),
                        ]),
                    ]),
                    el('td', {
                        className: 'py-3.5 px-4 text-xs text-base-content/65 whitespace-nowrap tabular-nums',
                        text: chunkLabel,
                    }),
                    el('td', { className: 'py-3.5 px-4 text-end whitespace-nowrap' }, [
                        el('div', { className: 'inline-flex items-center gap-1' }, [
                            el('button', {
                                type: 'button',
                                className: 'btn btn-ghost btn-xs',
                                text: t('kb_edit'),
                                onClick: () => openEditModal(article),
                            }),
                            el('button', {
                                type: 'button',
                                className: 'btn btn-ghost btn-xs text-error',
                                text: t('kb_delete'),
                                onClick: () => {
                                    deletingId = article.id;
                                    deleteModal?.showModal();
                                },
                            }),
                        ]),
                    ]),
                ])
            );
        }
    };

    const loadArticles = async () => {
        errorBanner?.classList.add('hidden');
        try {
            const response = await apiRequest('/api/knowledge-articles');
            renderArticles(Array.isArray(response?.data) ? response.data : []);
        } catch (error) {
            const msg = error instanceof ApiError ? error.message : t('kb_load_failed');
            if (errorBanner) {
                errorBanner.textContent = msg;
                errorBanner.classList.remove('hidden');
            }
            showToast(msg, 'error');
        }
    };

    newBtn?.addEventListener('click', openCreateModal);
    emptyNewBtn?.addEventListener('click', openCreateModal);
    modalClose?.addEventListener('click', () => modal?.close());
    cancelBtn?.addEventListener('click', () => modal?.close());

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFormErrors();
        if (!submitBtn) return;

        const payload = {
            title: titleInput?.value.trim() || '',
            locale: localeInput?.value || 'en',
            body: bodyInput?.value.trim() || '',
            is_published: Boolean(publishedInput?.checked),
        };

        submitBtn.disabled = true;
        submitBtn.textContent = t('saving');

        try {
            const isEdit = editingId !== null;
            await apiRequest(isEdit ? `/api/knowledge-articles/${editingId}` : '/api/knowledge-articles', {
                method: isEdit ? 'PATCH' : 'POST',
                body: payload,
            });
            modal?.close();
            showToast(t(isEdit ? 'kb_updated' : 'kb_created'), 'success');
            await loadArticles();
        } catch (error) {
            const msg = error instanceof ApiError ? error.message : t('kb_save_failed');
            if (formError) {
                formError.textContent = msg;
                formError.classList.remove('hidden');
            }
            if (error instanceof ApiError && error.errors) {
                for (const [field, messages] of Object.entries(error.errors)) {
                    const target = document.querySelector(`[data-kb-error="${field}"]`);
                    if (target && Array.isArray(messages) && messages.length > 0) {
                        target.textContent = String(messages[0]);
                        target.classList.remove('hidden');
                    }
                }
            }
            showToast(msg, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = t('save_changes');
        }
    });

    cancelDeleteBtn?.addEventListener('click', () => deleteModal?.close());
    confirmDeleteBtn?.addEventListener('click', async () => {
        if (!deletingId || !confirmDeleteBtn) return;
        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.textContent = t('deleting');

        try {
            await apiRequest(`/api/knowledge-articles/${deletingId}`, { method: 'DELETE' });
            deleteModal?.close();
            showToast(t('kb_deleted'), 'success');
            await loadArticles();
        } catch (error) {
            deleteModal?.close();
            showToast(error instanceof ApiError ? error.message : t('kb_delete_failed'), 'error');
        } finally {
            deletingId = null;
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.textContent = t('kb_delete');
        }
    });

    try {
        const user = await fetchCurrentUser();
        renderSidebarUser(user);

        if (!user) {
            gate?.classList.remove('hidden');
            return;
        }

        if (user.role !== 'admin' && !(user.permissions || []).includes('knowledge.manage')) {
            gateSignIn?.classList.add('hidden');
            gate?.classList.remove('hidden');
            return;
        }

        newBtn?.classList.remove('hidden');
        const helpLink = document.getElementById('kb-help-link');
        if (helpLink && user.organization?.slug) {
            helpLink.href = `/help/${user.organization.slug}`;
            helpLink.classList.remove('hidden');
        }
        content?.classList.remove('hidden');
        await loadArticles();
    } catch {
        gate?.classList.remove('hidden');
    }
}
