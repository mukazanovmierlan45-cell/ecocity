<!DOCTYPE html>
<html lang="ru">
<head><meta charset="utf-8"><title>EcoCity</title></head>
<body style="margin:0;padding:24px;background:#eaf6ec;color:#1b2a21;font:16px/1.6 Arial,sans-serif">
<div style="max-width:560px;margin:0 auto;padding:24px;background:#ffffff;border-radius:12px">
<p style="margin:0 0 16px;color:#16452c;font-size:22px;font-weight:bold">EcoCity</p>
{{ $slot }}
<p style="margin:24px 0 0;color:#4d5f54;font-size:14px">{{ config('ecocity.contacts.address') }}, {{ config('ecocity.contacts.phone') }}</p>
</div>
</body>
</html>
