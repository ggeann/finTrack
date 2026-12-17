<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::whereNull('user_id')->orWhere('user_id', auth()->id())->orderBy('type')->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    public function create()
    {
        return view('categories.create', ['category' => new Category]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'type' => ['required', 'in:income,expense']]);

        if (auth()->user()->isAdmin() && $request->input('scope') === 'default') {
            Category::create($data);

            return redirect()->route('categories.index')->with('success', 'Kategori default berhasil ditambahkan untuk semua pengguna.');
        }

        auth()->user()->categories()->create($data);

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        $this->authorizeManager($category);

        return view('categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $this->authorizeManager($category);
        $category->update($request->validate(['name' => ['required', 'string', 'max:100'], 'type' => ['required', 'in:income,expense']]));

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        $this->authorizeManager($category);
        if ($category->transactions()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi.');
        }
        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Kategori berhasil dihapus.');
    }

    private function authorizeManager(Category $category): void
    {
        abort_unless(($category->user_id !== null && $category->user_id === auth()->id()) || ($category->user_id === null && auth()->user()->isAdmin()), 403);
    }
}
