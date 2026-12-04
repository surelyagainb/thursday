<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify your email address</title>
</head>
<body style="margin:0;padding:28px;background:#f4f6fa;font-family:Arial,sans-serif;color:#20283a">
    <div style="max-width:520px;margin:0 auto;padding:30px;background:#fff;border:1px solid #e5e9f0;border-radius:12px">
        <p style="margin:0 0 8px;color:#0f2f63;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase">Municipality of Victoria · Oriental Mindoro</p>
        <h1 style="margin:0 0 14px;font-size:22px;color:#0f2f63">Verify your email address</h1>
        <p style="line-height:1.6;margin:0 0 22px">Hello {{ $name }}, confirm this email address to receive your Citizen ID and sign-in instructions.</p>
        <p style="margin:0 0 22px">
            <a href="{{ $verificationUrl }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#0f2f63;color:#fff;font-size:14px;font-weight:bold;text-decoration:none">Verify email address</a>
        </p>
        <p style="margin:0 0 12px;color:#637087;font-size:13px;line-height:1.6">This link expires in 30 minutes and can only be used to verify this request.</p>
        <p style="margin:0;color:#637087;font-size:12px;line-height:1.6">If you did not request this, you can safely ignore this email. Your account email will not be changed unless the link is opened.</p>
    </div>
</body>
</html>
