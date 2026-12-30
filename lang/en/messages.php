<?php

return [
    'invite_subject' => 'You are invited to join :company',
    'invite_line' => 'You have been invited to join :company on Relay. The link works for 7 days.',
    'invite_action' => 'Accept invitation',
    'invite_invalid' => 'This invitation is invalid or has expired.',
    'reset_link_sent' => 'If that email has an account, a reset link has been sent.',
    'reset_invalid' => 'This reset link is invalid or has expired.',
    'reset_done' => 'Your password has been changed. You can sign in now.',
    'two_factor_required' => 'Enter the code from your authenticator app.',
    'two_factor_invalid' => 'That code is not valid.',
    'too_many_attachments' => 'This ticket already has the maximum number of attachments.',
    'invalid_credentials' => 'The provided credentials are incorrect.',
    'payload_too_large' => 'Request payload is too large.',
    'assistant_no_match' => 'I could not find a relevant article in our knowledge base for your question. Would you like to open a support ticket so our team can help you directly?',
    'assistant_unavailable' => 'The help assistant is temporarily unavailable. Please try again shortly or open a support ticket.',
    'summary_unavailable' => 'Unable to generate a ticket summary right now. Please try again shortly.',

    'priority_low' => 'Low',
    'priority_medium' => 'Medium',
    'priority_high' => 'High',
    'priority_urgent' => 'Urgent',

    'status_open' => 'Open',
    'status_in_progress' => 'In progress',
    'status_resolved' => 'Resolved',
    'status_closed' => 'Closed',

    'uncategorized' => 'uncategorized',

    'email_subject' => '[:priority_upper] Ticket #:id: :title',
    'email_heading' => 'High-priority ticket alert (:priority_upper)',
    'email_intro' => 'A ticket has been classified as high priority and requires attention.',
    'email_ticket_id' => 'Ticket ID',
    'email_title' => 'Title',
    'email_priority' => 'Priority',
    'email_category' => 'Category',
    'email_status' => 'Status',
    'email_description' => 'Description',
    'email_suggested_reply' => 'Suggested reply',
    'email_footer' => 'This internal notification was sent automatically to agents and admins.',

    'telegram_alert_header' => '[:priority_upper] Ticket #:id',
    'telegram_category' => 'Category: :category',
    'telegram_status' => 'Status: :status',
    'telegram_action' => 'Action: Open the helpdesk dashboard to review details.',
];
