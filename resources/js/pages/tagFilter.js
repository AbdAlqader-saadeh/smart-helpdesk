import { apiRequest, getCachedUser } from '../lib/api';
import { el } from '../lib/dom';

/** Fill the staff-only tag filter of the ticket list; the dashboard script does the filtering. */
export async function initTagFilter() {
    const select = document.getElementById('filter-tag');
    if (!select || !['agent', 'admin'].includes(getCachedUser()?.role)) return;

    try {
        const { data } = await apiRequest('/api/tags');
        data.forEach((tag) => select.appendChild(el('option', { value: tag.id, text: tag.name })));
        select.classList.toggle('hidden', data.length === 0);
    } catch {
        // The list works without the filter.
    }
}
