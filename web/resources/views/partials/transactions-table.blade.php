{{-- $transactions: iterable of Transaction; $showUser: also show whose transaction it is (admin only) --}}
@if($transactions->isEmpty())
    <p class="text-muted">No transactions yet.</p>
@else
    <div class="orders-list table-scroll">
        <table class="orders-table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    @if($showUser ?? false)<th scope="col">User</th>@endif
                    <th scope="col">Type</th>
                    <th scope="col">Plan</th>
                    <th scope="col">Amount</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->created_at->format('M j, Y H:i') }}</td>
                        @if($showUser ?? false)
                            <td>
                                @if($transaction->user)
                                    <a href="{{ route('adminportal.user', $transaction->user) }}">{{ $transaction->user->email }}</a>
                                @endif
                            </td>
                        @endif
                        <td>{{ $transaction->type_label }}</td>
                        <td>{{ $transaction->plan_label }}</td>
                        <td>{{ $transaction->formatted_amount }}</td>
                        <td><span class="badge {{ $transaction->status === 'succeeded' ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($transaction->status) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
