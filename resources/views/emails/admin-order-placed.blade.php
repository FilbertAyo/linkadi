@extends('emails.layout')

@section('title', 'New Order #'.$order->id)
@section('header_title', 'New NFC card order #'.$order->id)

@section('content')
    <h2>New order #{{ $order->id }}</h2>

    <table class="info-table" role="presentation">
        <tr>
            <th>Order ID</th>
            <td>#{{ $order->id }}</td>
        </tr>
        <tr>
            <th>Customer</th>
            <td>{{ $order->user->name }}</td>
        </tr>
        <tr>
            <th>Email</th>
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
            <th>Shipping</th>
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

    <p class="muted">Payment status: {{ $order->payment_status }}</p>
@endsection

@section('footer')
    <p>Linkadi — automated notification for administrators.</p>
@endsection
