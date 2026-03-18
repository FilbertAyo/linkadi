<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Linkadi')</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.6;
            color: #333333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 0;
        }
        .email-header {
            background: #8e1616;
            padding: 32px 20px;
            text-align: center;
            color: #ffffff;
        }
        .email-header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 600;
        }
        .email-body {
            padding: 30px 24px;
        }
        .email-body h2 {
            color: #333333;
            font-size: 22px;
            margin-bottom: 16px;
        }
        .email-body p {
            margin-bottom: 14px;
            font-size: 16px;
            line-height: 1.8;
        }
        .cta-button {
            display: inline-block;
            background: #8e1616;
            color: #ffffff;
            text-decoration: none;
            padding: 14px 30px;
            border-radius: 5px;
            font-weight: 600;
            margin: 16px 0;
            font-size: 16px;
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 24px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }
        .email-footer p {
            margin: 5px 0;
            font-size: 14px;
            color: #6c757d;
        }
        .divider {
            height: 1px;
            background-color: #e9ecef;
            margin: 24px 0;
        }

        @stack('styles')
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>@yield('header_title', 'Linkadi')</h1>
        </div>

        <div class="email-body">
            @yield('content')
        </div>

        <div class="email-footer">
            @hasSection('footer')
                @yield('footer')
            @else
                <p><strong>Linkadi</strong></p>
                <p>{{ config('app.url') }}</p>
            @endif
        </div>
    </div>
</body>
</html>
