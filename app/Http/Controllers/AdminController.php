<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

class AdminController extends Controller
{
    public function users()
    {
        $users = User::withCount('transactions')->orderBy('name')->paginate(15);

        return view('admin.users', compact('users'));
    }

    public function stats()
    {
        return view('admin.stats', ['userCount' => User::count(), 'transactionCount' => Transaction::count(), 'categoryCount' => Category::count()]);
    }
}
