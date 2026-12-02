@extends('layouts.admin')

@section('title', 'Users')

@section('content')
<section class="dashboard-stats" aria-label="Totals">
    <div class="stat-card">
        <div class="stat-card-value">{{ $userCount }}</div>
        <div class="stat-card-label">Registered users</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-value">{{ $galleryCount }}</div>
        <div class="stat-card-label">Galleries</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-value">{{ $orderCount }}</div>
        <div class="stat-card-label">Orders</div>
    </div>
    @include('partials.money-totals')
</section>

<section aria-label="Registered users">
    <div class="orders-list table-scroll">
        <table class="orders-table">
            <thead>
                <tr>
                    <th scope="col">User</th>
                    <th scope="col">Registered</th>
                    <th scope="col">Email verified</th>
                    <th scope="col">Plan</th>
                    <th scope="col">Galleries</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="font-medium">{{ $user->name }}</div>
                            <div class="text-sm text-muted">{{ $user->email }}</div>
                        </td>
                        <td>{{ $user->created_at->format('M j, Y') }}</td>
                        <td>{{ $user->hasVerifiedEmail() ? 'Yes' : 'No' }}</td>
                        <td>{{ ucfirst($user->subscription_tier ?? 'free') }}</td>
                        <td>{{ $user->galleries_count }}</td>
                        <td><a href="{{ route('adminportal.user', $user) }}" class="btn btn-sm btn-secondary">Galleries and orders</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No users have registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</section>
@endsection
