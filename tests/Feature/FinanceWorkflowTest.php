<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_users_receive_the_user_role(): void
    {
        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'user']);
    }

    public function test_dashboard_shows_monthly_totals_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $income = Category::create(['name' => 'Gaji', 'type' => 'income']);
        $expense = Category::create(['name' => 'Makan', 'type' => 'expense']);
        Transaction::create(['user_id' => $user->id, 'category_id' => $income->id, 'amount' => 1200000, 'transaction_date' => now()->startOfMonth()]);
        Transaction::create(['user_id' => $user->id, 'category_id' => $expense->id, 'amount' => 200000, 'transaction_date' => now()]);
        Transaction::create(['user_id' => $user->id, 'category_id' => $expense->id, 'amount' => 900000, 'transaction_date' => now()->subMonth()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('1.200.000')
            ->assertSee('200.000')
            ->assertSee('1.000.000');
    }

    public function test_users_cannot_view_other_users_transactions(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $category = Category::create(['name' => 'Belanja', 'type' => 'expense']);
        $transaction = Transaction::create(['user_id' => $owner->id, 'category_id' => $category->id, 'amount' => 50000, 'description' => 'Transaksi privat', 'transaction_date' => now()]);

        $this->actingAs($visitor)->get(route('transactions.edit', $transaction))->assertForbidden();
        $this->actingAs($visitor)->get(route('transactions.index'))->assertDontSee('Transaksi privat');
        $this->put(route('transactions.update', $transaction), [])->assertForbidden();
        $this->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_negative_transaction_amount_is_rejected(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Belanja', 'type' => 'expense']);

        $this->actingAs($user)->post(route('transactions.store'), [
            'category_id' => $category->id,
            'amount' => -1,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transactions_can_be_created_updated_deleted_filtered_and_paginated(): void
    {
        $user = User::factory()->create();
        $food = Category::create(['name' => 'Makanan', 'type' => 'expense']);
        $salary = Category::create(['name' => 'Gaji', 'type' => 'income']);
        $this->actingAs($user);

        $this->post(route('transactions.store'), [
            'category_id' => $food->id,
            'amount' => 25000,
            'description' => 'Makan baru',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('transactions.index'))->assertSessionHas('success');
        $created = Transaction::where('description', 'Makan baru')->firstOrFail();
        $this->put(route('transactions.update', $created), [
            'category_id' => $food->id,
            'amount' => 30000,
            'description' => 'Makan diperbarui',
            'transaction_date' => now()->toDateString(),
        ])->assertRedirect(route('transactions.index'));
        $this->assertDatabaseHas('transactions', ['id' => $created->id, 'amount' => 30000, 'description' => 'Makan diperbarui']);
        $this->delete(route('transactions.destroy', $created))->assertRedirect(route('transactions.index'));

        for ($index = 0; $index < 12; $index++) {
            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $food->id,
                'amount' => 1000 + $index,
                'description' => 'Makan '.$index,
                'transaction_date' => now()->startOfMonth()->addDays($index),
            ]);
        }
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'amount' => 100000,
            'description' => 'Gaji bulan lalu',
            'transaction_date' => now()->subMonth(),
        ]);

        $query = ['month' => now()->month, 'year' => now()->year, 'category_id' => $food->id, 'type' => 'expense'];
        $this->get(route('transactions.index', $query))->assertOk()->assertSee('Makan 11')->assertDontSee('Gaji bulan lalu')->assertDontSee('Makan 0');
        $this->get(route('transactions.index', [...$query, 'page' => 2]))->assertOk()->assertSee('Makan 0');
    }

    public function test_used_categories_cannot_be_deleted_and_regular_users_cannot_open_admin_pages(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['user_id' => $user->id, 'name' => 'Pribadi', 'type' => 'expense']);
        Transaction::create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 10000, 'transaction_date' => now()]);

        $this->actingAs($user)->delete(route('categories.destroy', $category))
            ->assertSessionHas('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh transaksi.');
        $this->get(route('admin.users'))->assertForbidden();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_users_can_manage_their_own_categories_but_not_shared_defaults(): void
    {
        $user = User::factory()->create();
        $sharedCategory = Category::create(['name' => 'Default', 'type' => 'expense']);
        $this->actingAs($user);

        $this->post(route('categories.store'), ['name' => 'Hobi', 'type' => 'expense'])
            ->assertRedirect(route('categories.index'));
        $personalCategory = Category::where('user_id', $user->id)->where('name', 'Hobi')->firstOrFail();

        $this->put(route('categories.update', $personalCategory), ['name' => 'Hobi dan rekreasi', 'type' => 'expense'])
            ->assertRedirect(route('categories.index'));
        $this->delete(route('categories.destroy', $personalCategory))->assertRedirect(route('categories.index'));
        $this->put(route('categories.update', $sharedCategory), ['name' => 'Diubah', 'type' => 'income'])->assertForbidden();

        $this->assertDatabaseMissing('categories', ['id' => $personalCategory->id]);
        $this->assertDatabaseHas('categories', ['id' => $sharedCategory->id, 'name' => 'Default']);
    }

    public function test_admin_can_view_user_list_and_statistics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.users'))->assertOk();
        $this->get(route('admin.stats'))->assertOk()->assertSee('Statistik aplikasi');
    }

    public function test_admin_can_create_a_shared_default_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'Kesehatan',
            'type' => 'expense',
            'scope' => 'default',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Kesehatan', 'user_id' => null, 'type' => 'expense']);
    }
}
