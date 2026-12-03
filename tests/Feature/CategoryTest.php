<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->account = $this->user->accounts()->create(['name' => 'Main', 'type' => 'bank', 'opening_balance' => 0]);
});

function catTx($test, Category $category, array $attributes = []): Transaction
{
    return Transaction::create($attributes + [
        'user_id' => $test->user->id,
        'account_id' => $test->account->id,
        'category_id' => $category->id,
        'type' => $category->type->value,
        'amount' => 100,
        'occurred_on' => '2026-11-10',
    ]);
}

it('keeps guests out', function () {
    $this->get('/categories')->assertRedirect('/login');
});

it('lists built-in and own categories with this users usage only', function () {
    $system = Category::create(['name' => 'Groceries', 'type' => 'expense']);
    $mine = Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);
    Category::create(['user_id' => User::factory()->create()->id, 'name' => 'Secret', 'type' => 'expense']);

    catTx($this, $mine);
    catTx($this, $mine);
    catTx($this, $mine);

    $other = User::factory()->create();
    $otherAccount = $other->accounts()->create(['name' => 'Theirs', 'type' => 'bank', 'opening_balance' => 0]);
    foreach (range(1, 5) as $i) {
        Transaction::create([
            'user_id' => $other->id,
            'account_id' => $otherAccount->id,
            'category_id' => $system->id,
            'type' => 'expense',
            'amount' => 1,
            'occurred_on' => '2026-11-10',
        ]);
    }

    $this->actingAs($this->user)->get('/categories')
        ->assertOk()
        ->assertSee('Groceries')
        ->assertSee('Built-in')
        ->assertSee('Pets')
        ->assertSee('3 transactions')
        ->assertSee('0 transactions')
        ->assertDontSee('Secret')
        ->assertDontSee('5 transactions');
});

it('creates an own category and trims the name', function () {
    $this->actingAs($this->user)->post('/categories', [
        'name' => '  Pets  ',
        'type' => 'expense',
        'color' => '#3B82F6',
    ])->assertRedirect('/categories');

    $this->assertDatabaseHas('categories', [
        'user_id' => $this->user->id,
        'name' => 'Pets',
        'type' => 'expense',
        'color' => '#3B82F6',
    ]);
});

it('rejects duplicate names within a type but allows them across types', function () {
    Category::create(['name' => 'Groceries', 'type' => 'expense']);
    Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);

    $this->actingAs($this->user);

    $this->post('/categories', ['name' => 'groceries', 'type' => 'expense'])->assertSessionHasErrors('name');
    $this->post('/categories', ['name' => 'PETS', 'type' => 'expense'])->assertSessionHasErrors('name');
    $this->post('/categories', ['name' => 'Groceries', 'type' => 'income'])->assertRedirect('/categories');
});

it('validates the category form', function () {
    $this->actingAs($this->user);

    $this->post('/categories', ['name' => '', 'type' => 'nope', 'color' => 'blue'])
        ->assertSessionHasErrors(['name', 'type', 'color']);
});

it('renames and recolours an own category but never changes its type', function () {
    $mine = Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);
    Category::create(['user_id' => $this->user->id, 'name' => 'Fuel', 'type' => 'expense']);

    $this->actingAs($this->user);

    $this->put("/categories/{$mine->id}", ['name' => 'Pets', 'type' => 'income', 'color' => '#EC4899'])
        ->assertRedirect('/categories');

    expect($mine->fresh()->type->value)->toBe('expense')
        ->and($mine->fresh()->color)->toBe('#EC4899');

    $this->put("/categories/{$mine->id}", ['name' => 'Animals', 'color' => '#EC4899'])->assertRedirect('/categories');
    expect($mine->fresh()->name)->toBe('Animals');

    $this->put("/categories/{$mine->id}", ['name' => 'fuel'])->assertSessionHasErrors('name');
});

it('forbids changing built-in or other users categories', function () {
    $system = Category::create(['name' => 'Groceries', 'type' => 'expense']);
    $theirs = Category::create(['user_id' => User::factory()->create()->id, 'name' => 'Theirs', 'type' => 'expense']);

    $this->actingAs($this->user);

    foreach ([$system, $theirs] as $category) {
        $this->get("/categories/{$category->id}/edit")->assertForbidden();
        $this->put("/categories/{$category->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->delete("/categories/{$category->id}")->assertForbidden();
    }

    expect($system->fresh()->name)->toBe('Groceries');
});

it('deletes an own category: transactions stay uncategorised, budgets and rules go', function () {
    $mine = Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);
    $system = Category::create(['name' => 'Groceries', 'type' => 'expense']);

    $transaction = catTx($this, $mine);
    $untouched = catTx($this, $system);
    $this->user->budgets()->create(['category_id' => $mine->id, 'amount' => 100]);
    $this->user->categoryRules()->create(['keyword' => 'vet', 'category_id' => $mine->id]);
    $recurring = $this->user->recurringTransactions()->create([
        'account_id' => $this->account->id,
        'category_id' => $mine->id,
        'type' => 'expense',
        'amount' => 5,
        'frequency' => 'monthly',
        'starts_on' => '2026-12-01',
        'next_run_on' => '2026-12-01',
    ]);

    $this->actingAs($this->user)->delete("/categories/{$mine->id}")->assertRedirect('/categories');

    expect(Category::find($mine->id))->toBeNull()
        ->and(Transaction::find($transaction->id))->not->toBeNull()
        ->and($transaction->fresh()->category_id)->toBeNull()
        ->and($untouched->fresh()->category_id)->toEqual($system->id)
        ->and($this->user->budgets()->count())->toBe(0)
        ->and($this->user->categoryRules()->count())->toBe(0)
        ->and($recurring->fresh()->category_id)->toBeNull();
});
