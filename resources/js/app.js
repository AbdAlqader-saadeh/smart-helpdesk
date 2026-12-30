import './bootstrap';
import { initLocaleSwitcher } from './lib/i18n';
import { initSidebar } from './lib/sidebar';
import { initTheme } from './lib/theme';
import { initAssistantPage } from './pages/assistant';
import { initAuthPage } from './pages/auth';
import { initDashboardPage } from './pages/dashboard';
import { initKnowledgeBasePage } from './pages/knowledgeBase';
import { initTicketDetailPage } from './pages/ticketDetail';

document.addEventListener('DOMContentLoaded', () => {
    initLocaleSwitcher();
    initTheme();
    initSidebar();

    const page = document.body.dataset.page;
    if (page === 'auth') {
        initAuthPage();
    } else if (page === 'dashboard') {
        initDashboardPage();
    } else if (page === 'ticket-detail') {
        initTicketDetailPage();
    } else if (page === 'assistant') {
        initAssistantPage();
    } else if (page === 'knowledge-base') {
        initKnowledgeBasePage();
    }
});
