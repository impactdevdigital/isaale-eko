{{-- Branded frame for the shop's emails. Tables and inline styles, so it looks the same in Gmail, Outlook and Apple Mail. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background:#F5F5F5;">
<div style="display:none;max-height:0;overflow:hidden;">@yield('preview')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F5F5F5;font-family:'DM Sans',Arial,Helvetica,sans-serif;color:#111111;">
    <tr><td align="center" style="padding:24px 12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background:#FFFFFF;border-radius:12px;overflow:hidden;">
            <tr><td align="center" style="background:#111111;padding:20px;border-bottom:6px solid #FFD21F;">
                <img src="{{ asset('images/logo-small-light.png') }}" width="110" alt="Ìsàlèè Èkó" style="display:block;border:0;color:#FFD21F;font-size:22px;font-weight:bold;">
            </td></tr>
            <tr><td style="padding:28px 24px;font-size:15px;line-height:23px;">
                @yield('body')
            </td></tr>
            <tr><td align="center" style="background:#FFFBEF;padding:20px 24px;font-size:12px;line-height:19px;color:#555555;">
                <strong style="color:#111111;">Ìsàlèè Èkó</strong>, African and Caribbean grocery<br>
                333 Main St, Saint John, NB E2K 1J1<br>
                {{ \App\Models\Setting::get('support_phone', '+1 506-333-7474') }} &middot;
                <a href="mailto:{{ \App\Models\Setting::get('support_email', 'support@isaleeeko.com') }}" style="color:#111111;">{{ \App\Models\Setting::get('support_email', 'support@isaleeeko.com') }}</a>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
