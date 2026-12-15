<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Magellan Solutions Library Login Code</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; overflow: hidden;">
        <tr>
            <td style="background: linear-gradient(135deg, #071426 0%, #0d2e54 100%); padding: 24px 28px; color: #ffffff;">
                <div style="font-size: 11px; letter-spacing: 0.16em; text-transform: uppercase; color: #7dd3fc; font-weight: 700;">
                    Magellan Solutions Library
                </div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 6px;">
                    Sign-In Verification Code
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding: 28px;">
                <p style="margin: 0 0 14px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                    Hello <strong>{{ $user->name }}</strong>,
                </p>
                <p style="margin: 0 0 22px 0; font-size: 14px; line-height: 1.6; color: #334155;">
                    Use the 6-digit verification code below to finish signing in to your Library Client account:
                </p>

                <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 22px;">
                    <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 32px; font-weight: 800; letter-spacing: 0.3em; color: #0b1324;">
                        {{ $code }}
                    </span>
                </div>

                <p style="margin: 0 0 10px 0; font-size: 13px; line-height: 1.5; color: #475569;">
                    This code will expire in <strong>{{ $expiresInMinutes }} minutes</strong> and can only be used once.
                </p>
                <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748b;">
                    If you did not attempt to sign in, you can safely ignore this email or reset your password immediately.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 16px 28px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b; text-align: center;">
                &copy; {{ date('Y') }} Magellan Solutions Library Management System
            </td>
        </tr>
    </table>
</body>
</html>
