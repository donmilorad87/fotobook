@extends('layouts.admin')

@section('title', $user->name)

@section('content')
<p class="text-muted">{{ $user->email }} · registered {{ $user->created_at->format('M j, Y') }} · {{ ucfirst($user->subscription_tier ?? 'free') }} plan</p>

<section class="admin__section" aria-labelledby="galleries-heading">
    <h2 id="galleries-heading" class="dashboard-section-title">Galleries ({{ $galleries->count() }})</h2>
    @if($galleries->isEmpty())
        <p class="text-muted">No galleries.</p>
    @else
        <div class="orders-list table-scroll">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th scope="col">Gallery</th>
                        <th scope="col">Created</th>
                        <th scope="col">Pictures</th>
                        <th scope="col">Orders</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($galleries as $gallery)
                        <tr>
                            <td><a href="{{ $gallery->public_url }}">{{ $gallery->name }}</a></td>
                            <td>{{ $gallery->created_at->format('M j, Y') }}</td>
                            <td>{{ $gallery->pictures_count }}</td>
                            <td>{{ $gallery->orders_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="admin__section" aria-labelledby="orders-heading">
    <h2 id="orders-heading" class="dashboard-section-title">Orders ({{ $orders->count() }})</h2>
    @if($orders->isEmpty())
        <p class="text-muted">No orders.</p>
    @else
        <div class="orders-list table-scroll">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Gallery</th>
                        <th scope="col">Selected photos</th>
                        <th scope="col">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $order->client_name }}</div>
                                <div class="text-sm text-muted">{{ $order->client_email }}</div>
                            </td>
                            <td>{{ $order->gallery->name }}</td>
                            <td>{{ count($order->selected_picture_ids ?? []) }}</td>
                            <td>{{ $order->created_at->format('M j, Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="admin__section" aria-labelledby="transactions-heading">
    <h2 id="transactions-heading" class="dashboard-section-title">Transactions ({{ $transactions->count() }})</h2>
    @include('partials.transactions-table')
</section>
@endsection
