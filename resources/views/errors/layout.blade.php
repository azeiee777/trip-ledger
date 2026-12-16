<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · TripLedger</title>
{{-- Self-contained on purpose: this page must work when the asset build is the problem --}}
<style>
body{margin:0;min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;background:#F6F7F9;color:#475569;font:400 15px/1.6 "Geist Variable",ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:400px;padding:32px 24px;text-align:center}
svg{display:block;margin:0 auto 28px}
h1{margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:600;letter-spacing:-.012em;line-height:1.35}
p{margin:0 0 24px}
.code{margin:24px 0 0;color:#94a3b8;font-size:13px}
a{display:inline-block;padding:0 16px;border-radius:8px;background:#182457;color:#fff;font-size:14px;font-weight:500;line-height:38px;text-decoration:none}
a:hover{background:#213172}a:focus-visible{outline:2px solid #3557C8;outline-offset:2px}
</style>
</head>
<body><main>
<svg width="40" height="40" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#182457"/><path d="M8 22.5h16" stroke="#647AC8" stroke-width="2" stroke-linecap="round"/><path d="M8 17.5l5-5 4 4 7-7" stroke="#fff" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/><circle cx="24" cy="9.5" r="2.25" fill="#12B76A"/></svg>
<h1>@yield('title')</h1>
<p>@yield('message')</p>
@hasSection('action')@yield('action')@else<a href="/">Go to TripLedger</a>@endif
<p class="code">Error @yield('code')</p>
</main></body>
</html>
