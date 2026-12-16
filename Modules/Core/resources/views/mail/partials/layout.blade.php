{{-- Shared email frame. Tables and inline styles, because mail clients ignore most CSS. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title')</title></head>
<body style="margin:0;padding:0;background:#F6F7F9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#334155;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F6F7F9;"><tr><td align="center" style="padding:32px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
        <tr><td style="padding:0 4px 16px;font-size:16px;font-weight:600;color:#0F172A;">TripLedger</td></tr>
        <tr><td style="background:#FFFFFF;border:1px solid #E3E7ED;border-radius:12px;padding:32px 28px;">
            <h1 style="margin:0 0 10px;font-size:20px;line-height:1.35;font-weight:600;color:#0F172A;">@yield('title')</h1>
            @yield('content')
        </td></tr>
        <tr><td style="padding:16px 4px;font-size:12px;line-height:1.6;color:#64748B;">@yield('reason')</td></tr>
    </table>
</td></tr></table>
</body>
</html>
