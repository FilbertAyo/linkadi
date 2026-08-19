<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'Linkadi')</title>
    <style>
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; outline: none; text-decoration: none; }
        body {
            margin: 0;
            padding: 0;
            width: 100% !important;
            height: 100% !important;
            background-color: #f5f5f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #111111;
        }
        a { color: #8e1616; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .email-body h1, .email-body h2 {
            color: #111111;
            font-size: 22px;
            font-weight: 600;
            line-height: 1.3;
            margin: 0 0 16px 0;
            letter-spacing: -0.02em;
        }
        .email-body p {
            margin: 0 0 16px 0;
            font-size: 15px;
            line-height: 1.7;
            color: #333333;
        }
        .email-body p:last-child { margin-bottom: 0; }
        .cta-button {
            display: inline-block;
            background-color: #8e1616;
            color: #ffffff !important;
            text-decoration: none !important;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            line-height: 1.4;
            letter-spacing: 0.01em;
        }
        .cta-button-outline {
            display: inline-block;
            background-color: #ffffff;
            color: #8e1616 !important;
            text-decoration: none !important;
            padding: 11px 23px;
            border-radius: 8px;
            border: 1px solid #8e1616;
            font-weight: 600;
            font-size: 14px;
            line-height: 1.4;
        }
        .cta-wrap { margin: 28px 0; }
        .panel {
            background-color: #fafafa;
            border: 1px solid #eeeeee;
            border-radius: 8px;
            padding: 20px 22px;
            margin: 24px 0;
        }
        .panel-accent {
            background-color: #fafafa;
            border: 1px solid #eeeeee;
            border-left: 3px solid #8e1616;
            border-radius: 8px;
            padding: 20px 22px;
            margin: 24px 0;
        }
        .panel p, .panel-accent p {
            margin: 0 0 8px 0;
            font-size: 14px;
            color: #333333;
        }
        .panel p:last-child, .panel-accent p:last-child { margin-bottom: 0; }
        .panel ul {
            margin: 12px 0 0 0;
            padding-left: 18px;
        }
        .panel li {
            margin: 0 0 8px 0;
            font-size: 14px;
            line-height: 1.6;
            color: #333333;
        }
        .panel li:last-child { margin-bottom: 0; }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 24px 0;
            font-size: 14px;
        }
        .info-table th {
            text-align: left;
            padding: 12px 0;
            color: #737373;
            font-weight: 500;
            width: 140px;
            vertical-align: top;
            border-bottom: 1px solid #eeeeee;
        }
        .info-table td {
            padding: 12px 0;
            color: #111111;
            border-bottom: 1px solid #eeeeee;
        }
        .info-table tr:last-child th,
        .info-table tr:last-child td { border-bottom: none; }
        .info-table .total-row th,
        .info-table .total-row td {
            font-weight: 600;
            color: #111111;
            font-size: 15px;
        }
        .fallback-link {
            word-break: break-all;
            color: #8e1616;
            font-size: 13px;
            line-height: 1.6;
        }
        .muted { color: #737373 !important; font-size: 13px !important; }
        .signoff { margin-top: 32px !important; }
        .email-footer p {
            margin: 0 0 6px 0;
            font-size: 12px;
            line-height: 1.6;
            color: #737373;
        }
        .email-footer a { color: #737373; text-decoration: underline; }

        @media only screen and (max-width: 620px) {
            .email-wrapper { padding: 16px 12px !important; }
            .email-card { width: 100% !important; }
            .email-pad { padding-left: 24px !important; padding-right: 24px !important; }
            .email-footer-pad { padding-left: 24px !important; padding-right: 24px !important; }
        }

        @stack('styles')
    </style>
</head>
<body>
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">
        @hasSection('preheader')
            @yield('preheader')
        @else
            @yield('header_title', 'Linkadi')
        @endif
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f5f5">
        <tr>
            <td class="email-wrapper" align="center" style="padding: 40px 16px;">
                <table role="presentation" class="email-card" width="560" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width: 560px; max-width: 560px; background-color: #ffffff; border-radius: 12px; overflow: hidden;">
                    <tr>
                        <td bgcolor="#8e1616" style="height: 4px; line-height: 4px; font-size: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="email-pad" align="center" style="padding: 28px 40px 0 40px;">
                            <a href="{{ config('app.url') }}" target="_blank" rel="noopener noreferrer" style="text-decoration: none;">
                                <img src="{{ asset('images/icon-email.png') }}" alt="Linkadi" width="36" height="36" style="display: block; width: 36px; height: 36px; border: 0; outline: none;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-body email-pad" style="padding: 28px 40px 40px 40px;">
                            @yield('content')
                        </td>
                    </tr>
                </table>

                <table role="presentation" class="email-card" width="560" cellpadding="0" cellspacing="0" border="0" style="width: 560px; max-width: 560px;">
                    <tr>
                        <td class="email-footer email-footer-pad" align="center" style="padding: 28px 40px 8px 40px;">
                            @hasSection('footer')
                                @yield('footer')
                            @else
                                <p><strong style="color: #111111;">Linkadi</strong></p>
                                <p>{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
