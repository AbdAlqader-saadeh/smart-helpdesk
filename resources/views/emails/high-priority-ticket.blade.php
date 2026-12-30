<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#f8fafc;color:#0f172a;font-family:'IBM Plex Sans Arabic','Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:20px 24px;border-bottom:1px solid #e2e8f0;background-color:#ffffff;">
                <span style="display:inline-block;padding:4px 10px;border-radius:9999px;background-color:{{ $ticket->priority === 'urgent' ? '#fef2f2' : '#fffbeb' }};color:{{ $ticket->priority === 'urgent' ? '#991b1b' : '#92400e' }};font-size:12px;font-weight:600;">
                    {{ $priorityLabel }}
                </span>
                <h1 style="margin:12px 0 4px;font-size:18px;font-weight:600;color:#0f172a;">
                    {{ __('messages.email_heading', ['priority_upper' => strtoupper((string) $ticket->priority), 'priority_label' => $priorityLabel]) }}
                </h1>
                <p style="margin:0;font-size:14px;color:#475569;">{{ __('messages.email_intro') }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;border-collapse:collapse;">
                    <tr>
                        <td style="padding:6px 0;color:#64748b;width:130px;vertical-align:top;">{{ __('messages.email_ticket_id') }}</td>
                        <td style="padding:6px 0;color:#0f172a;font-weight:600;"><span dir="ltr">#{{ $ticket->id }}</span></td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;vertical-align:top;">{{ __('messages.email_title') }}</td>
                        <td style="padding:6px 0;color:#0f172a;font-weight:500;">{{ $ticket->title }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;vertical-align:top;">{{ __('messages.email_priority') }}</td>
                        <td style="padding:6px 0;color:#0f172a;">{{ $priorityLabel }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;vertical-align:top;">{{ __('messages.email_category') }}</td>
                        <td style="padding:6px 0;color:#0f172a;">{{ $categoryLabel }}</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;vertical-align:top;">{{ __('messages.email_status') }}</td>
                        <td style="padding:6px 0;color:#0f172a;">{{ $statusLabel }}</td>
                    </tr>
                </table>

                <div style="margin-top:16px;padding-top:16px;border-top:1px solid #e2e8f0;">
                    <p style="margin:0 0 6px;font-size:12px;font-weight:600;color:#64748b;">{{ __('messages.email_description') }}</p>
                    <p style="margin:0;font-size:14px;color:#1e293b;white-space:pre-line;">{{ $descriptionExcerpt }}</p>
                </div>

                @if ($suggestedReplyExcerpt !== '')
                    <div style="margin-top:16px;padding:14px 16px;border:1px solid #c7d2fe;border-radius:10px;background-color:#eef2ff;">
                        <p style="margin:0 0 6px;font-size:12px;font-weight:600;color:#3730a3;">{{ __('messages.email_suggested_reply') }}</p>
                        <p style="margin:0;font-size:14px;color:#1e1b4b;white-space:pre-line;">{{ $suggestedReplyExcerpt }}</p>
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:14px 24px;border-top:1px solid #e2e8f0;background-color:#f8fafc;font-size:12px;color:#64748b;">
                {{ __('messages.email_footer') }}
            </td>
        </tr>
    </table>
</body>
</html>
