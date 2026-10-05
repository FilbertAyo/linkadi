@extends('emails.layout')

@section('title', 'New Order #'.$order->id)
@section('header_title', 'New '.$order->typeLabel().' order #'.$order->id)

@section('content')
    <h2>New {{ $order->typeLabel() }} order #{{ $order->id }}</h2>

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
            <td>{{ $order->user?->name ?: 'Not set yet' }}</td>
        </tr>
        <tr>
            <th>Phone</th>
            <td>{{ $order->user?->phone ?: 'Not provided' }}</td>
        </tr>
        <tr>
            <th>Email</th>
            <td>{{ $order->user?->email ?: 'Not provided' }}</td>
        </tr>
        @if($order->package)
            <tr>
                <th>Package</th>
                <td>{{ $order->package->name }}</td>
            </tr>
        @endif
        <tr>
            <th>Quantity</th>
            <td>{{ $order->quantity }} {{ Str::plural($order->isRenewal() ? 'profile' : 'card', $order->quantity) }}</td>
        </tr>
        <tr>
            <th>Subscription</th>
            <td>{{ $order->subscription_years }} {{ Str::plural('year', $order->subscription_years) }}</td>
        </tr>
        @if(filled($order->shipping_address))
            <tr>
                <th>Shipping</th>
                <td>{{ $order->shipping_address }}</td>
            </tr>
        @endif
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

    <p class="muted">Payment status: {{ $order->payment_status }}</p>

    <div class="cta-wrap">
        <a href="{{ route('admin.orders.show', $order) }}" class="cta-button">View order</a>
    </div>
@endsection

@section('footer')
    <p>Linkadi — automated notification for administrators.</p>
@endsection
