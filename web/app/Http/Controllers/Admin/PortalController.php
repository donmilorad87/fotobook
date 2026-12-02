<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\View\View;

class PortalController extends Controller
{
    /**
     * Totals and the list of registered users.
     */
    public function index(): View
    {
        return view('admin.index', [
            'users' => User::withCount('galleries')->latest()->paginate(25),
            'userCount' => User::count(),
            'galleryCount' => Gallery::count(),
            'orderCount' => Order::count(),
            'money' => Transaction::moneyTotals(),
        ]);
    }

    /**
     * One user's galleries, orders and transactions.
     */
    public function user(User $user): View
    {
        $galleries = $user->galleries()->withCount(['pictures', 'orders'])->latest()->get();

        return view('admin.user', [
            'user' => $user,
            'galleries' => $galleries,
            'orders' => Order::with('gallery')->whereIn('gallery_id', $galleries->pluck('id'))->latest()->get(),
            'transactions' => $user->transactions()->get(),
        ]);
    }

    /**
     * Every transaction, with the money received.
     */
    public function transactions(): View
    {
        return view('admin.transactions', [
            'transactions' => Transaction::with('user')->latest()->paginate(50),
            'money' => Transaction::moneyTotals(),
        ]);
    }
}
