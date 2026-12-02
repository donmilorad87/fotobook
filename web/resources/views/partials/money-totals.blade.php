{{-- $money: array{paid: int, refunded: int, net: int} in cents --}}
<div class="stat-card">
    <div class="stat-card-value">{{ \App\Models\Transaction::formatCents($money['net']) }}</div>
    <div class="stat-card-label">Money received (after refunds)</div>
</div>
<div class="stat-card">
    <div class="stat-card-value">{{ \App\Models\Transaction::formatCents($money['paid']) }}</div>
    <div class="stat-card-label">Payments</div>
</div>
<div class="stat-card">
    <div class="stat-card-value">{{ \App\Models\Transaction::formatCents($money['refunded']) }}</div>
    <div class="stat-card-label">Refunds</div>
</div>
