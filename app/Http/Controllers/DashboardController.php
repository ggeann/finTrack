<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        $base = Transaction::where('transactions.user_id', $userId)
            ->whereMonth('transactions.transaction_date', now()->month)
            ->whereYear('transactions.transaction_date', now()->year);
        $income = (clone $base)->whereHas('category', fn ($query) => $query->where('type', 'income'))->sum('amount');
        $expense = (clone $base)->whereHas('category', fn ($query) => $query->where('type', 'expense'))->sum('amount');
        $latest = Transaction::with('category')->where('user_id', $userId)->latest('transaction_date')->take(5)->get();
        $chartRows = (clone $base)->whereHas('category', fn ($query) => $query->where('type', 'expense'))
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('SUM(transactions.amount) as total'))->groupBy('categories.name')->get();

        return view('dashboard', ['income' => $income, 'expense' => $expense, 'balance' => $income - $expense, 'latest' => $latest, 'chartLabels' => $chartRows->pluck('name'), 'chartValues' => $chartRows->pluck('total')]);
    }
}
