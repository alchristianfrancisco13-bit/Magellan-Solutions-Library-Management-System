<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Overdue Book Notice</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; overflow: hidden;">
        <tr>
            <td style="background: linear-gradient(135deg, #071426 0%, #0d2e54 100%); padding: 24px 28px; color: #ffffff; border-bottom: 4px solid #e11d48;">
                <div style="font-size: 11px; letter-spacing: 0.16em; text-transform: uppercase; color: #fda4af; font-weight: 700;">
                    {{ $librarySettings['library_name'] ?? 'Magellan Solutions Library' }}
                </div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 6px;">
                    Overdue Book Notice
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px;">
                <p style="margin: 0 0 14px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                    Hello <strong>{{ $recipientName }}</strong>,
                </p>
                <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                    This is a friendly reminder that your borrowed book is now <strong>overdue</strong>. Daily overdue penalties are accruing until the book is returned and confirmed by the library administrator.
                </p>

                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; margin-bottom: 22px; overflow: hidden;">
                    <tr>
                        <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b; width: 40%;">Book Title</td>
                        <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; font-weight: 700; color: #0b1324;">
                            {{ $bookTitle }}
                            @if ($bookAuthor)
                                <div style="font-size: 12px; font-weight: 400; color: #475569; margin-top: 2px;">{{ $bookAuthor }}</div>
                            @endif
                            @if ($bookIsbn)
                                <div style="font-size: 11px; font-weight: 400; color: #64748b; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; margin-top: 2px;">ISBN: {{ $bookIsbn }}</div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">Due Date</td>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; font-weight: 600; color: #0f172a;">{{ $dueDate }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">Days Overdue</td>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; font-weight: 700; color: #be123c;">
                            {{ $overdueDays }} {{ $overdueDays === 1 ? 'day' : 'days' }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">Daily Penalty Rate</td>
                        <td style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; color: #334155;">{{ $formattedDailyRate }} / day</td>
                    </tr>
                    <tr>
                        <td style="padding: 13px 16px; font-size: 12px; font-weight: 600; color: #475569; background-color: #fff1f2;">Current Accrued Penalty</td>
                        <td style="padding: 13px 16px; font-size: 16px; font-weight: 800; color: #be123c; background-color: #fff1f2;">{{ $formattedFine }}</td>
                    </tr>
                </table>

                <div style="text-align: center; margin-bottom: 20px;">
                    <a href="{{ $finesUrl }}" style="display: inline-block; background-color: #0b1324; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700; padding: 12px 24px; border-radius: 9999px;">
                        View My Fines &amp; Borrowings
                    </a>
                </div>

                <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748b;">
                    Please return this item as soon as possible to avoid additional daily charges. If you have already returned the book, please coordinate with the library desk.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 16px 28px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b; text-align: center; line-height: 1.6;">
                <div style="font-weight: 600; color: #334155;">{{ $librarySettings['library_name'] ?? 'Magellan Solutions Library' }}</div>
                @if (! empty($librarySettings['library_hours']))
                    <div>Hours: {{ $librarySettings['library_hours'] }}</div>
                @endif
                @if (! empty($librarySettings['library_address']))
                    <div>{{ $librarySettings['library_address'] }}</div>
                @endif
                @if (! empty($librarySettings['library_email']) || ! empty($librarySettings['library_phone']))
                    <div>{{ implode(' · ', array_filter([$librarySettings['library_email'] ?? null, $librarySettings['library_phone'] ?? null])) }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
