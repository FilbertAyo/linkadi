@extends('emails.layout')

@section('title', 'Payment Received #'.$order->id)
@section('header_title', 'Payment received for order #'.$order->id)

@section('content')
    <h2>Payment received for order #{{ $order->id }}</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>Order ID</th>
            <td>#{{ $order->id }}</td>
        </tr>
        <tr>
            <th>Type</th>
            <td>{{ $order->typeLabel() }}</td>
        </tr>
        <tr>
            <th>Customer</th>
            <td>{{ $order->user?->name ?: ($order->user?->phone ?: 'Unknown') }}</td>
        </tr>
        @if($order->package)
            <tr>
                <th>Package</th>
                <td>{{ $order->package->name }}</td>
            </tr>
        @endif
        <tr>
            <th>Method</th>
            <td>{{ $order->payment_method ?: 'Not recorded' }}</td>
        </tr>
        <tr>
            <th>Reference</th>
            <td>{{ $order->payment_reference ?: 'Not recorded' }}</td>
        </tr>
        <tr>
            <th>Paid at</th>
            <td>{{ ($order->paid_at ?? now())->timezone(config('app.timezone'))->format('d M Y, H:i') }}</td>
        </tr>
        <tr class="total-row">
            <th>Amount</th>
            <td>{{ number_format($order->total_price) }} TZS</td>
        </tr>
    </table>

    <div class="cta-wrap">
        <a href="{{ route('admin.orders.show', $order) }}" class="cta-button">View order</a>
    </div>
@endsection

@section('footer')
    <p>Linkadi — automated notification for administrators.</p>
@endsection
