<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Workspace Invitation</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 32px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px;">
        <h2 style="margin: 0 0 12px; font-size: 20px; color: #0f172a;">
            Join {{ $invitation->workspace->name }} on WorkSphere
        </h2>

        <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #475569;">
            <strong>{{ $invitation->inviter->name }}</strong> has invited you to join
            <strong>{{ $invitation->workspace->name }}</strong> as a
            <strong>{{ $invitation->role->label() }}</strong>.
        </p>

        <p style="margin: 24px 0;">
            <a
                href="{{ $invitationUrl }}"
                style="display: inline-block; background-color: #4f46e5; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 14px; padding: 12px 22px; border-radius: 8px;"
            >
                Review &amp; Respond to Invitation
            </a>
        </p>

        <p style="margin: 0 0 8px; font-size: 12px; color: #64748b;">
            This invitation expires on {{ $invitation->expires_at->toDayDateTimeString() }} UTC.
        </p>

        <p style="margin: 0; font-size: 12px; color: #94a3b8;">
            If you weren't expecting this invitation, you can safely ignore this email or decline it using the link above.
        </p>
    </div>
</body>
</html>
