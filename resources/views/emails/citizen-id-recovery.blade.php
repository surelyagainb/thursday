<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Victoria Citizen ID</title>
</head>
<body style="margin:0;padding:28px;background:#f4f6fa;font-family:Arial,sans-serif;color:#20283a">
    <div style="max-width:520px;margin:0 auto;padding:30px;background:#fff;border:1px solid #e5e9f0;border-radius:12px">
        <p style="margin:0 0 8px;color:#0f2f63;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase">Municipality of Victoria · Oriental Mindoro</p>
        <h1 style="margin:0 0 14px;font-size:22px;color:#0f2f63">Your Citizen ID</h1>
        <p style="line-height:1.6;margin:0 0 16px">Hello {{ $name }}, here are the citizen account details you requested.</p>
        <div style="margin:0 0 18px;padding:16px;background:#eef2f7;border:1px solid #d5e0f0;border-radius:10px">
            <p style="margin:0 0 6px;color:#637087;font-size:12px;font-weight:bold;text-transform:uppercase">Citizen ID</p>
            <p style="margin:0;color:#0f2f63;font-size:20px;font-weight:bold;letter-spacing:.04em">{{ $citizenId }}</p>
        </div>
        <p style="line-height:1.6;margin:0 0 22px">Registered Barangay: <strong>{{ $barangay }}</strong></p>
        <p style="margin:0 0 22px">
            <a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#0f2f63;color:#fff;font-size:14px;font-weight:bold;text-decoration:none">Return to sign in</a>
        </p>
        <p style="margin:0 0 18px;color:#637087;font-size:13px;line-height:1.6">If you need to set or reset your password, choose “Forgot password?” on the sign-in page.</p>
        <p style="margin:0;color:#637087;font-size:12px;line-height:1.6">If you did not request this email, you can safely ignore it. Do not share your Citizen ID with anyone you do not trust.</p>
    </div>
</body>
</html>
