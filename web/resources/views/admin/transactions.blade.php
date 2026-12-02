@extends('layouts.admin')

@section('title', 'Transactions')

@section('content')
<section class="dashboard-stats" aria-label="Money received">
    @include('partials.money-totals')
</section>

@include('partials.transactions-table', ['showUser' => true])
{{ $transactions->links() }}
@endsection
