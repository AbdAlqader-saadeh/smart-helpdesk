<?php

return [
    // Strip emails, cards, IBANs and phone numbers from customer text sent to the AI.
    'redact_pii' => (bool) env('AI_REDACT_PII', true),


    // Lets webhooks reach local addresses. Never enable in production.
    'allow_private_webhooks' => (bool) env('WEBHOOKS_ALLOW_PRIVATE', false),

    'max_request_bytes' => (int) env('MAX_REQUEST_BYTES', 65536),
];
