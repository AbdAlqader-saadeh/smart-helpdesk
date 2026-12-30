const LOCALE_KEY = 'helpdesk_locale';

const DICTIONARY = {
    en: {
        // Common
        dark_mode: 'Dark mode',
        light_mode: 'Light mode',
        dismiss: 'Dismiss notification',
        retry: 'Retry',
        unknown: 'Unknown',
        pending: 'Pending',
        untitled_ticket: 'Untitled ticket',
        network_error: 'Network error. Please check your connection and try again.',
        err_401: 'Please sign in to continue.',
        err_403: 'You do not have permission to perform this action.',
        err_404: 'The requested resource was not found.',
        err_422: 'Please check the highlighted fields and try again.',
        err_500: 'Server error. Please try again in a moment.',
        err_generic: 'Something went wrong. Please try again.',

        // Roles, statuses, priorities
        role_customer: 'Customer',
        role_agent: 'Agent',
        role_admin: 'Admin',
        status_open: 'Open',
        status_in_progress: 'In progress',
        status_resolved: 'Resolved',
        status_closed: 'Closed',
        priority_low: 'Low',
        priority_medium: 'Medium',
        priority_high: 'High',
        priority_urgent: 'Urgent',
        sentiment_label: 'Sentiment',
        sentiment_positive: 'Positive',
        sentiment_neutral: 'Neutral',
        sentiment_negative: 'Negative',
        sentiment_angry: 'Angry',

        // Relative time
        just_now: 'Just now',
        minutes_ago: '{n}m ago',
        hours_ago: '{n}h ago',
        days_ago: '{n}d ago',

        // Auth
        auth_heading_login: 'Sign in to Relay',
        auth_heading_register: 'Create your account',
        auth_sub_login: 'Access your helpdesk workspace.',
        auth_sub_register: 'Start submitting and tracking tickets.',
        auth_btn_login: 'Sign in',
        auth_btn_register: 'Create account',
        auth_btn_logging_in: 'Signing in…',
        auth_btn_registering: 'Creating account…',
        auth_failed: 'Authentication failed.',
        auth_success_login: 'Signed in successfully.',
        auth_success_register: 'Account created. Welcome!',
        signed_out: 'Signed out successfully.',

        // Dashboard
        total_count: '{total} total',
        stats_truncated: 'Showing stats for first {shown} of {total} tickets',
        empty_match_title: 'No matching tickets',
        empty_match_desc: 'Try adjusting your search or clearing the active filters.',
        empty_none_title: 'No tickets yet',
        empty_none_create: 'Create your first ticket to trigger AI triage and track progress.',
        empty_none_wait: 'Incoming customer tickets will appear here automatically.',
        zero_matching: '0 matching tickets',
        zero_tickets: '0 tickets',
        showing_tickets: 'Showing {from}–{to} of {total} tickets',
        showing_filtered: 'Showing {from}–{to} of {total} filtered tickets',
        open_ticket_aria: 'Open ticket #{id}: {title}',
        tickets_refreshed: 'Tickets refreshed.',
        unable_load_tickets: 'Unable to load tickets.',
        failed_load_tickets: 'Failed to load tickets',
        session_error: 'Unable to verify session.',
        create_ticket_btn: 'Create ticket',
        creating_ticket_btn: 'Creating…',
        ticket_created: 'Ticket #{id} created. AI triage queued.',
        create_failed: 'Failed to create ticket.',

        // Ticket Detail
        detail_doc_title: 'Ticket #{id} — Relay',
        detail_meta: 'Created {created} · Updated {updated}',
        timeline_submitted: 'Ticket submitted',
        timeline_ai_done: 'AI triage completed',
        timeline_ai_queued: 'AI triage queued',
        timeline_ai_done_body: 'Classified automatically using Gemini triage.',
        timeline_ai_queued_body: 'Background jobs classify category, priority, and embeddings after submission.',
        timeline_latest_update: 'Latest update',
        timeline_latest_body: 'Current status is {status} with {priority} priority.',
        match_percent: '{pct}% match',
        similar_error: 'Unable to load similar tickets.',
        error_access_denied: 'Access denied',
        error_not_found: 'Ticket not found',
        error_load_ticket: 'Could not load ticket',
        error_generic_retry: 'Please try again.',
        suggestion_inserted_copied: 'Suggested reply inserted and copied.',
        suggestion_inserted: 'Suggested reply inserted into composer.',
        suggestion_copied: 'Suggested reply copied to clipboard.',
        copy_manual: 'Select the text manually to copy.',
        draft_empty: 'Draft is empty.',
        draft_copied: 'Draft copied to clipboard.',
        action_failed: "The action failed.",
        assignment_saved: "Assignment saved.",
        unassigned: "Unassigned",
        no_team: "No team",
        sla_response: "First response",
        sla_resolution: "Resolution",
        sla_due: "Due",
        sla_done: "Done",
        sla_breached: "Overdue",
        internal_note: "Internal",
        delete_file: "Delete file",
        delete_file_confirm: "Delete this file?",
        add_member: "Add member",
        remove_member: "Remove",
        delete_team: "Delete",
        delete_team_confirm: "Delete the team {name}?",
        no_teams: "No teams yet.",
        audit_empty: "No changes recorded yet.",
        audit_system: "System",
        audit_changed: "changed",
        audit_arrow: "→",
        field_status: "Status",
        field_priority: "Priority",
        field_category: "Category",
        field_assignee_id: "Assignee #",
        field_team_id: "Team #",
        field_is_published: "Published",
        field_is_internal: "Internal",
        field_name: "Name",
        field_title: "Title",
        field_description: "Description",
        field_body: "Text",
        field_suggested_reply: "Suggested reply",
        field_user_id: "User #",
        audit_ticket_created: "Ticket created",
        audit_ticket_updated: "Ticket updated",
        audit_ticket_deleted: "Ticket deleted",
        audit_ticket_response_breached: "Response deadline missed",
        audit_ticket_resolution_breached: "Resolution deadline missed",
        audit_ticket_reply_created: "Reply added",
        audit_ticket_reply_updated: "Reply updated",
        audit_ticket_reply_deleted: "Reply deleted",
        audit_ticket_attachment_created: "File uploaded",
        audit_ticket_attachment_deleted: "File deleted",
        audit_team_created: "Team created",
        audit_team_updated: "Team updated",
        audit_team_deleted: "Team deleted",
        audit_team_member_added: "Member added to team",
        audit_team_member_removed: "Member removed from team",
        audit_knowledge_article_created: "Article created",
        audit_knowledge_article_updated: "Article updated",
        audit_knowledge_article_deleted: "Article deleted",
        signup_link_copied: 'Signup link copied.',
        draft_cleared: 'Draft cleared.',
        save_changes: 'Save changes',
        saving: 'Saving…',
        ticket_updated: 'Ticket updated successfully.',
        update_failed: 'Failed to update ticket.',
        delete_ticket_btn: 'Delete ticket',
        deleting: 'Deleting…',
        ticket_deleted: 'Ticket #{id} deleted.',
        delete_failed: 'Failed to delete ticket.',
        replies_empty: 'No replies yet. Add the first reply below.',
        replies_load_failed: 'Unable to load replies.',
        reply_empty_error: 'Please write a reply before sending.',
        reply_sending: 'Sending…',
        send_reply: 'Send reply',
        reply_sent: 'Reply sent.',
        reply_send_failed: 'Failed to send reply.',
        reply_deleted: 'Reply deleted.',
        reply_delete_failed: 'Failed to delete reply.',
        delete_reply_btn: 'Delete reply',
        delete_reply_aria: 'Delete reply by {author}',
        replies_page_label: 'Page {page} of {last}',
        summarize_btn: 'Summarize',
        summarizing: 'Summarizing…',
        summary_cached: 'Cached',
        summary_fresh: 'Fresh',
        summary_generated: 'Generated {time}',
        summary_outdated: 'New reply added — click Summarize to refresh.',
        summary_failed: 'Unable to generate summary.',
        summary_rate_limited: 'Too many summary requests. Please wait a minute and try again.',

        // RAG Assistant & Knowledge Base
        assistant_send: 'Ask',
        assistant_thinking: 'Searching…',
        assistant_sources: 'Sources',
        assistant_open_ticket: 'Open a support ticket',
        assistant_empty_question: 'Please enter a question (at least 3 characters).',
        assistant_rate_limited: 'Too many questions sent. Please wait a minute and try again.',
        kb_published: 'Published',
        kb_draft: 'Draft',
        kb_chunks_status: '{embedded}/{total} embedded',
        kb_chunks_pending: 'Pending',
        kb_edit: 'Edit',
        kb_delete: 'Delete',
        kb_modal_create: 'Create article',
        kb_modal_edit: 'Edit article',
        kb_created: 'Article created and queued for embedding.',
        kb_updated: 'Article updated.',
        kb_deleted: 'Article deleted.',
        kb_save_failed: 'Failed to save article.',
        kb_load_failed: 'Unable to load articles.',
        kb_delete_failed: 'Failed to delete article.',
    },
    ar: {
        // Common
        dark_mode: 'الوضع الداكن',
        light_mode: 'الوضع الفاتح',
        dismiss: 'إغلاق الإشعار',
        retry: 'إعادة المحاولة',
        unknown: 'غير معروف',
        pending: 'قيد التحليل',
        untitled_ticket: 'تذكرة بدون عنوان',
        network_error: 'خطأ في الاتصال بالشبكة. تحقق من اتصالك وأعد المحاولة.',
        err_401: 'يُرجى تسجيل الدخول للمتابعة.',
        err_403: 'ليست لديك صلاحية لتنفيذ هذا الإجراء.',
        err_404: 'العنصر المطلوب غير موجود.',
        err_422: 'يُرجى مراجعة الحقول المميّزة وإعادة المحاولة.',
        err_500: 'خطأ في الخادم. يُرجى المحاولة لاحقاً.',
        err_generic: 'حدث خطأ غير متوقع. يُرجى المحاولة مرة أخرى.',

        // Roles, statuses, priorities
        role_customer: 'عميل',
        role_agent: 'موظف دعم',
        role_admin: 'مدير',
        status_open: 'مفتوحة',
        status_in_progress: 'قيد المعالجة',
        status_resolved: 'محلولة',
        status_closed: 'مغلقة',
        priority_low: 'منخفضة',
        priority_medium: 'متوسطة',
        priority_high: 'عالية',
        priority_urgent: 'عاجلة',
        sentiment_label: 'الشعور',
        sentiment_positive: 'إيجابي',
        sentiment_neutral: 'محايد',
        sentiment_negative: 'سلبي',
        sentiment_angry: 'غاضب',

        // Relative time
        just_now: 'الآن',
        minutes_ago: 'منذ {n} د',
        hours_ago: 'منذ {n} س',
        days_ago: 'منذ {n} ي',

        // Auth
        auth_heading_login: 'تسجيل الدخول إلى ريلاي',
        auth_heading_register: 'إنشاء حساب جديد',
        auth_sub_login: 'ادخل إلى مساحة عمل الدعم الفني.',
        auth_sub_register: 'ابدأ في إرسال ومتابعة تذاكر الدعم.',
        auth_btn_login: 'تسجيل الدخول',
        auth_btn_register: 'إنشاء حساب',
        auth_btn_logging_in: 'جاري تسجيل الدخول…',
        auth_btn_registering: 'جاري إنشاء الحساب…',
        auth_failed: 'فشل تسجيل الدخول.',
        auth_success_login: 'تم تسجيل الدخول بنجاح.',
        auth_success_register: 'تم إنشاء الحساب بنجاح. أهلاً بك!',
        signed_out: 'تم تسجيل الخروج بنجاح.',

        // Dashboard
        total_count: 'الإجمالي: {total}',
        stats_truncated: 'الإحصائيات لأول {shown} من أصل {total} تذكرة',
        empty_match_title: 'لا توجد تذاكر مطابقة',
        empty_match_desc: 'جرّب تعديل كلمة البحث أو مسح الفلاتر النشطة.',
        empty_none_title: 'لا توجد تذاكر بعد',
        empty_none_create: 'أنشئ أول تذكرة لبدء التصنيف الذكي ومتابعة الحالة.',
        empty_none_wait: 'ستظهر تذاكر العملاء الواردة هنا تلقائياً.',
        zero_matching: '0 تذاكر مطابقة',
        zero_tickets: '0 تذاكر',
        showing_tickets: 'عرض {from}–{to} من أصل {total} تذكرة',
        showing_filtered: 'عرض {from}–{to} من أصل {total} تذكرة مطابقة',
        open_ticket_aria: 'فتح التذكرة #{id}: {title}',
        tickets_refreshed: 'تم تحديث التذاكر.',
        unable_load_tickets: 'تعذّر تحميل التذاكر.',
        failed_load_tickets: 'فشل تحميل التذاكر',
        session_error: 'تعذّر التحقق من الجلسة.',
        create_ticket_btn: 'إنشاء تذكرة',
        creating_ticket_btn: 'جاري الإنشاء…',
        ticket_created: 'تم إنشاء التذكرة #{id} وجدولة التصنيف الذكي.',
        create_failed: 'تعذّر إنشاء التذكرة.',

        // Ticket Detail
        detail_doc_title: 'تذكرة #{id} — ريلاي',
        detail_meta: 'تاريخ الإنشاء {created} · آخر تحديث {updated}',
        timeline_submitted: 'تم إرسال التذكرة',
        timeline_ai_done: 'اكتمل التصنيف الذكي',
        timeline_ai_queued: 'التصنيف الذكي قيد الانتظار',
        timeline_ai_done_body: 'تم تصنيف التذكرة تلقائياً عبر Gemini.',
        timeline_ai_queued_body: 'تعمل مهام الخلفية على تصنيف الفئة والأولوية وتوليد التضمين الدلالي.',
        timeline_latest_update: 'آخر تحديث',
        timeline_latest_body: 'الحالة الحالية {status} بأولوية {priority}.',
        match_percent: 'تطابق {pct}%',
        similar_error: 'تعذّر تحميل التذاكر المشابهة.',
        error_access_denied: 'غير مصرح بالوصول',
        error_not_found: 'التذكرة غير موجودة',
        error_load_ticket: 'تعذّر تحميل التذكرة',
        error_generic_retry: 'يُرجى المحاولة مرة أخرى.',
        suggestion_inserted_copied: 'تم إدراج الرد المقترح ونسخه إلى الحافظة.',
        suggestion_inserted: 'تم إدراج الرد المقترح في محرر الرد.',
        suggestion_copied: 'تم نسخ الرد المقترح إلى الحافظة.',
        copy_manual: 'حدّد النص يدوياً لنسخه.',
        draft_empty: 'المسودة فارغة.',
        draft_copied: 'تم نسخ المسودة إلى الحافظة.',
        action_failed: "تعذّر تنفيذ العملية.",
        assignment_saved: "تم حفظ الإسناد.",
        unassigned: "غير مسندة",
        no_team: "بدون فريق",
        sla_response: "أول رد",
        sla_resolution: "الحل",
        sla_due: "الموعد",
        sla_done: "تم",
        sla_breached: "متأخر",
        internal_note: "داخلي",
        delete_file: "حذف الملف",
        delete_file_confirm: "حذف هذا الملف؟",
        add_member: "إضافة عضو",
        remove_member: "إزالة",
        delete_team: "حذف",
        delete_team_confirm: "حذف فريق {name}؟",
        no_teams: "لا توجد فرق بعد.",
        audit_empty: "لا توجد تغييرات مسجلة بعد.",
        audit_system: "النظام",
        audit_changed: "تغيّر",
        audit_arrow: "←",
        field_status: "الحالة",
        field_priority: "الأولوية",
        field_category: "التصنيف",
        field_assignee_id: "المسؤول رقم",
        field_team_id: "الفريق رقم",
        field_is_published: "منشور",
        field_is_internal: "داخلي",
        field_name: "الاسم",
        field_title: "العنوان",
        field_description: "الوصف",
        field_body: "النص",
        field_suggested_reply: "الرد المقترح",
        field_user_id: "المستخدم رقم",
        audit_ticket_created: "أُنشئت التذكرة",
        audit_ticket_updated: "عُدّلت التذكرة",
        audit_ticket_deleted: "حُذفت التذكرة",
        audit_ticket_response_breached: "تأخر موعد الرد",
        audit_ticket_resolution_breached: "تأخر موعد الحل",
        audit_ticket_reply_created: "أضيف رد",
        audit_ticket_reply_updated: "عُدّل رد",
        audit_ticket_reply_deleted: "حُذف رد",
        audit_ticket_attachment_created: "رُفع ملف",
        audit_ticket_attachment_deleted: "حُذف ملف",
        audit_team_created: "أُنشئ فريق",
        audit_team_updated: "عُدّل فريق",
        audit_team_deleted: "حُذف فريق",
        audit_team_member_added: "أضيف عضو للفريق",
        audit_team_member_removed: "أزيل عضو من الفريق",
        audit_knowledge_article_created: "أُنشئ مقال",
        audit_knowledge_article_updated: "عُدّل مقال",
        audit_knowledge_article_deleted: "حُذف مقال",
        signup_link_copied: 'تم نسخ رابط التسجيل.',
        draft_cleared: 'تم مسح المسودة.',
        save_changes: 'حفظ التغييرات',
        saving: 'جاري الحفظ…',
        ticket_updated: 'تم تحديث التذكرة بنجاح.',
        update_failed: 'تعذّر تحديث التذكرة.',
        delete_ticket_btn: 'حذف التذكرة',
        deleting: 'جاري الحذف…',
        ticket_deleted: 'تم حذف التذكرة #{id}.',
        delete_failed: 'تعذّر حذف التذكرة.',
        replies_empty: 'لا توجد ردود بعد. أضف أول رد أدناه.',
        replies_load_failed: 'تعذّر تحميل الردود.',
        reply_empty_error: 'يُرجى كتابة رد قبل الإرسال.',
        reply_sending: 'جاري الإرسال…',
        send_reply: 'إرسال الرد',
        reply_sent: 'تم إرسال الرد.',
        reply_send_failed: 'تعذّر إرسال الرد.',
        reply_deleted: 'تم حذف الرد.',
        reply_delete_failed: 'تعذّر حذف الرد.',
        delete_reply_btn: 'حذف الرد',
        delete_reply_aria: 'حذف رد {author}',
        replies_page_label: 'صفحة {page} من {last}',
        summarize_btn: 'تلخيص',
        summarizing: 'جاري التلخيص…',
        summary_cached: 'من الذاكرة المؤقتة',
        summary_fresh: 'محدّث الآن',
        summary_generated: 'تم التوليد {time}',
        summary_outdated: 'تمت إضافة رد جديد — اضغط تلخيص للتحديث.',
        summary_failed: 'تعذّر إنشاء الملخص.',
        summary_rate_limited: 'تم إرسال عدد كبير من طلبات التلخيص. يُرجى الانتظار دقيقة والمحاولة مجدداً.',

        // RAG Assistant & Knowledge Base
        assistant_send: 'إرسال',
        assistant_thinking: 'جاري البحث…',
        assistant_sources: 'المصادر',
        assistant_open_ticket: 'فتح تذكرة دعم',
        assistant_empty_question: 'يُرجى كتابة سؤال لا يقل عن 3 أحرف.',
        assistant_rate_limited: 'تم إرسال عدد كبير من الأسئلة. يُرجى الانتظار دقيقة والمحاولة مجدداً.',
        kb_published: 'منشور',
        kb_draft: 'مسودة',
        kb_chunks_status: '{embedded}/{total} مضمّن',
        kb_chunks_pending: 'قيد المعالجة',
        kb_edit: 'تعديل',
        kb_delete: 'حذف',
        kb_modal_create: 'إنشاء مقال',
        kb_modal_edit: 'تعديل مقال',
        kb_created: 'تم إنشاء المقال وجدولة التجزئة والتضمين.',
        kb_updated: 'تم تحديث المقال بنجاح.',
        kb_deleted: 'تم حذف المقال.',
        kb_save_failed: 'تعذّر حفظ المقال.',
        kb_load_failed: 'تعذّر تحميل المقالات.',
        kb_delete_failed: 'تعذّر حذف المقال.',
    },
};

export function getLocale() {
    const htmlLang = document.documentElement.getAttribute('lang');
    if (htmlLang === 'ar' || htmlLang === 'en') {
        return htmlLang;
    }
    const bodyLocale = document.body?.dataset?.locale;
    if (bodyLocale === 'ar' || bodyLocale === 'en') {
        return bodyLocale;
    }
    return 'en';
}

export function isRtl() {
    return getLocale() === 'ar';
}

export function t(key, params = {}) {
    const locale = getLocale();
    const table = DICTIONARY[locale] || DICTIONARY.en;
    let text = table[key] ?? DICTIONARY.en[key] ?? key;

    for (const [k, v] of Object.entries(params)) {
        text = text.replaceAll(`{${k}}`, String(v));
    }

    return text;
}

export function translateRole(role) {
    return t(`role_${role || 'customer'}`);
}

export function translateStatus(status) {
    return t(`status_${status || 'open'}`);
}

export function translatePriority(priority) {
    return t(`priority_${priority || 'medium'}`);
}

export function translateSentiment(sentiment) {
    return t(`sentiment_${sentiment || 'neutral'}`);
}

export function setLocale(nextLocale) {
    const resolved = nextLocale === 'ar' ? 'ar' : 'en';

    try {
        localStorage.setItem(LOCALE_KEY, resolved);
    } catch {
        // Ignore storage restrictions.
    }

    const secureFlag = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${LOCALE_KEY}=${resolved}; path=/; max-age=31536000; SameSite=Lax${secureFlag}`;

    window.location.reload();
}

export function initLocaleSwitcher() {
    document.querySelectorAll('[data-locale-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = btn.dataset.nextLocale || (getLocale() === 'ar' ? 'en' : 'ar');
            setLocale(next);
        });
    });
}
