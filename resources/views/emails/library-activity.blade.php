@php
    $accentColor = match (true) {
        str_contains($type ?? '', 'overdue'), str_contains($type ?? '', 'rejected'), str_contains($type ?? '', 'declined') => '#fda4af',
        str_contains($type ?? '', 'due_soon'), str_contains($type ?? '', 'pending'), str_contains($type ?? '', 'requested') => '#fde68a',
        str_contains($type ?? '', 'available'), str_contains($type ?? '', 'confirmed'), str_contains($type ?? '', 'approved'), str_contains($type ?? '', 'paid') => '#6ee7b7',
        default => '#7dd3fc',
    };
    $borderAccent = match (true) {
        str_contains($type ?? '', 'overdue'), str_contains($type ?? '', 'rejected'), str_contains($type ?? '', 'declined') => '#e11d48',
        str_contains($type ?? '', 'due_soon'), str_contains($type ?? '', 'pending'), str_contains($type ?? '', 'requested') => '#d97706',
        str_contains($type ?? '', 'available'), str_contains($type ?? '', 'confirmed'), str_contains($type ?? '', 'approved'), str_contains($type ?? '', 'paid') => '#059669',
        default => '#0284c7',
    };
    $libraryName = $librarySettings['library_name'] ?? 'Magellan Solutions Library';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; overflow: hidden;">
        <tr>
            <td style="background: linear-gradient(135deg, #071426 0%, #0d2e54 100%); padding: 24px 28px; color: #ffffff; border-bottom: 4px solid {{ $borderAccent }};">
                <div style="font-size: 11px; letter-spacing: 0.16em; text-transform: uppercase; color: {{ $accentColor }}; font-weight: 700;">
                    {{ $libraryName }}
                </div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 6px;">
                    {{ $title }}
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px;">
                <p style="margin: 0 0 14px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                    Hello <strong>{{ $recipientName }}</strong>,
                </p>

                <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 18px; margin-bottom: 22px; font-size: 14px; line-height: 1.6; color: #0f172a;">
                    {{ $messageText }}
                </div>

                <div style="text-align: center; margin-bottom: 20px;">
                    <a href="{{ $actionFullUrl }}" style="display: inline-block; background-color: #0b1324; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700; padding: 12px 24px; border-radius: 9999px;">
                        Open Library Portal
                    </a>
                </div>

                <p style="margin: 0; font-size: 11px; line-height: 1.5; color: #64748b; word-break: break-all;">
                    If you have trouble clicking the button, copy and paste this link into your browser:<br>
                    <a href="{{ $actionFullUrl }}" style="color: #0284c7; text-decoration: underline;">{{ $actionFullUrl }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 16px 28px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b; text-align: center; line-height: 1.6;">
                <div style="font-weight: 600; color: #334155;">{{ $libraryName }}</div>
                @if (! empty($librarySettings['library_hours']))
                    <div>Hours: {{ $librarySettings['library_hours'] }}</div>
                @endif
                @if (! empty($librarySettings['library_address']))
                    <div>{{ $librarySettings['library_address'] }}</div>
                @endif
                @if (! empty($librarySettings['library_email']) || ! empty($librarySettings['library_phone']))
                    <div>{{ implode(' · ', array_filter([$librarySettings['library_email'] ?? null, $librarySettings['library_phone'] ?? null])) }}</div>
                @endif
                <div style="margin-top: 6px;">&copy; {{ date('Y') }} Magellan Solutions Library Management System</div>
            </td>
        </tr>
    </table>
</body>
</html>
