<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order #{{ $order->id }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4; }
        .email-container { max-width: 600px; margin: 0 auto; background: #fff; }
        .email-header { background: #8e1616; padding: 24px 20px; color: #fff; }
        .email-header h1 { margin: 0; font-size: 22px; font-weight: 600; }
        .email-body { padding: 24px 20px; }
        .email-body h2 { color: #333; font-size: 18px; margin: 0 0 16px 0; }
        .info-table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px; }
        .info-table th { text-align: left; padding: 8px 12px; background: #f8f9fa; border: 1px solid #e9ecef; font-weight: 600; width: 140px; }
        .info-table td { padding: 8px 12px; border: 1px solid #e9ecef; }
        .total-row { font-weight: 700; font-size: 16px; background: #f8f9fa; }
        .email-footer { background: #f8f9fa; padding: 16px 20px; text-align: center; font-size: 12px; color: #6c757d; border-top: 1px solid #e9ecef; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>New NFC Card Order #{{ $order->id }}</h1>
        </div>
        <div class="email-body">
            <h2>Order details</h2>
            <table class="info-table">
                <tr>
                    <th>Order ID</th>
                    <td>#{{ $order->id }}</td>
                </tr>
                <tr>
                    <th>Customer</th>
                    <td>{{ $order->user->name }}</td>
                </tr>
                <tr>
                    <th>Customer email</th>
                    <td>{{ $order->user->email }}</td>
                </tr>
                <tr>
                    <th>Package</th>
                    <td>{{ $order->package->name }}</td>
                </tr>
                <tr>
                    <th>Quantity</th>
                    <td>{{ $order->quantity }} {{ Str::plural('card', $order->quantity) }}</td>
                </tr>
                <tr>
                    <th>Subscription</th>
                    <td>{{ $order->subscription_years }} {{ Str::plural('year', $order->subscription_years) }}</td>
                </tr>
                <tr>
                    <th>Shipping address</th>
                    <td>{{ $order->shipping_address }}</td>
                </tr>
                @if($order->notes)
                <tr>
                    <th>Notes</th>
                    <td>{{ $order->notes }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <th>Total</th>
                    <td>{{ number_format($order->total_price) }} TZS</td>
                </tr>
            </table>
            <p style="margin: 0; font-size: 13px; color: #6c757d;">Payment status: {{ $order->payment_status }}</p>
        </div>
        <div class="email-footer">
            <p style="margin: 0;">Linkadi – This is an automated notification for administrators.</p>
        </div>
    </div>
</body>
</html>
