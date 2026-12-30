import './bootstrap';
import { initLocaleSwitcher } from './lib/i18n';
import { initSidebar } from './lib/sidebar';
import { initTheme } from './lib/theme';
import { initAiAutomationSettings, initTicketAutomation } from './pages/aiAutomation';
import { initAccountPage } from './pages/account';
import { initAssistantPage } from './pages/assistant';
import { initAuthPage } from './pages/auth';
import { initDashboardPage } from './pages/dashboard';
import { initKnowledgeBasePage } from './pages/knowledgeBase';
import { initSecurityPage } from './pages/security';
import { initSettingsPage } from './pages/settings';
import { initTicketDetailPage } from './pages/ticketDetail';
import { initTicketExtras } from './pages/ticketExtras';
import { initWidgetPage } from './pages/widget';
import { initSettingsFields } from './pages/settingsFields';
import { initTicketFields } from './pages/ticketFields';
import { initVoiceInput } from './lib/voice';
import { initAnalyticsPage } from './pages/analytics';
import { initSsoPage } from './pages/sso';
import { initStaffTools } from './pages/staffTools';
import { initTagFilter } from './pages/tagFilter';

document.addEventListener('DOMContentLoaded', () => {
    initLocaleSwitcher();
    initTheme();
    initSidebar();

    initVoiceInput();

    const page = document.body.dataset.page;
    if (page === 'auth') {
        initAuthPage();
    } else if (page === 'dashboard') {
        initDashboardPage();
        initTagFilter();
    } else if (page === 'ticket-detail') {
        initTicketDetailPage();
        initTicketExtras();
        initStaffTools();
        initTicketFields();
        initTicketAutomation();
    } else if (page === 'sso') {
        initSsoPage();
    } else if (page === 'analytics') {
        initAnalyticsPage();
    } else if (page === 'widget') {
        initWidgetPage();
    } else if (page === 'account') {
        initAccountPage();
    } else if (page === 'security') {
        initSecurityPage();
    } else if (page === 'settings') {
        initSettingsPage();
        initSettingsFields();
        initAiAutomationSettings();
    } else if (page === 'assistant') {
        initAssistantPage();
    } else if (page === 'knowledge-base') {
        initKnowledgeBasePage();
    }
});
