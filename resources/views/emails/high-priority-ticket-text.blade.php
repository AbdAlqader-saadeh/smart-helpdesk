{{ __('messages.email_heading', ['priority_upper' => strtoupper((string) $ticket->priority), 'priority_label' => $priorityLabel]) }}
{{ __('messages.email_intro') }}

{{ __('messages.email_ticket_id') }}: #{{ $ticket->id }}
{{ __('messages.email_title') }}: {{ $ticket->title }}
{{ __('messages.email_priority') }}: {{ $priorityLabel }}
{{ __('messages.email_category') }}: {{ $categoryLabel }}
{{ __('messages.email_status') }}: {{ $statusLabel }}

{{ __('messages.email_description') }}:
{{ $descriptionExcerpt }}
@if ($suggestedReplyExcerpt !== '')

{{ __('messages.email_suggested_reply') }}:
{{ $suggestedReplyExcerpt }}
@endif

{{ __('messages.email_footer') }}
