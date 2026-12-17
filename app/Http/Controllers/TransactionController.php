<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = auth()->user()->transactions()->with('category');
        if ($request->filled('month')) {
            $query->whereMonth('transaction_date', $request->integer('month'));
        }
        if ($request->filled('year')) {
            $query->whereYear('transaction_date', $request->integer('year'));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('type')) {
            $query->whereHas('category', fn ($builder) => $builder->where('type', $request->string('type')->toString()));
        }
        if ($request->filled('search')) {
            $query->where('description', 'like', '%'.$request->string('search')->toString().'%');
        }
        $transactions = $query->latest('transaction_date')->paginate(10)->withQueryString();
        $categories = Category::whereNull('user_id')->orWhere('user_id', auth()->id())->orderBy('name')->get();

        return view('transactions.index', compact('transactions', 'categories'));
    }

    public function create()
    {
        $categories = Category::whereNull('user_id')->orWhere('user_id', auth()->id())->orderBy('name')->get();

        return view('transactions.create', compact('categories'));
    }

    public function store(Request $request)
    {
        auth()->user()->transactions()->create($this->validatedData($request));

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil ditambahkan.');
    }

    public function edit(Transaction $transaction)
    {
        $this->authorizeOwner($transaction);
        $categories = Category::whereNull('user_id')->orWhere('user_id', auth()->id())->orderBy('name')->get();

        return view('transactions.edit', compact('transaction', 'categories'));
    }

    public function update(Request $request, Transaction $transaction)
    {
        $this->authorizeOwner($transaction);
        $transaction->update($this->validatedData($request));

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Transaction $transaction)
    {
        $this->authorizeOwner($transaction);
        $transaction->delete();

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
            'description' => ['nullable', 'string', 'max:255'],
            'transaction_date' => ['required', 'date'],
        ]);
        abort_unless(Category::whereKey($data['category_id'])->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', auth()->id()))->exists(), 403);

        return $data;
    }

    private function authorizeOwner(Transaction $transaction): void
    {
        abort_unless($transaction->user_id === auth()->id(), 403);
    }
}
