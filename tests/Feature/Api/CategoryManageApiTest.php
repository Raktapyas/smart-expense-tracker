<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->account = $this->user->accounts()->create(['name' => 'Main', 'type' => 'bank', 'opening_balance' => 0]);
    Sanctum::actingAs($this->user);
});

it('requires a token to change categories', function () {
    app('auth')->forgetGuards();
    $this->app['auth']->guard('sanctum')->forgetUser();

    $this->withHeaders(['Authorization' => ''])->postJson('/api/v1/categories', ['name' => 'x', 'type' => 'expense'])
        ->assertUnauthorized();
});

it('reports usage counts for this user only', function () {
    $system = Category::create(['name' => 'Groceries', 'type' => 'expense']);

    foreach (range(1, 2) as $i) {
        Transaction::create([
            'user_id' => $this->user->id,
            'account_id' => $this->account->id,
            'category_id' => $system->id,
            'type' => 'expense',
            'amount' => 1,
            'occurred_on' => '2026-11-10',
        ]);
    }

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

    $row = collect($this->getJson('/api/v1/categories')->assertOk()->json('data'))->firstWhere('name', 'Groceries');

    expect($row['usage']['transactions'])->toBe(2)
        ->and($row['usage']['budgets'])->toBe(0)
        ->and($row['is_custom'])->toBeFalse();
});

it('creates an own category with a default colour and zero usage', function () {
    $this->postJson('/api/v1/categories', ['name' => ' Pets ', 'type' => 'expense'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pets')
        ->assertJsonPath('data.type', 'expense')
        ->assertJsonPath('data.color', '#64748B')
        ->assertJsonPath('data.is_custom', true)
        ->assertJsonPath('data.usage.transactions', 0);
});

it('validates new categories', function () {
    Category::create(['name' => 'Groceries', 'type' => 'expense']);

    $this->postJson('/api/v1/categories', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'type']);
    $this->postJson('/api/v1/categories', ['name' => 'groceries', 'type' => 'expense'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson('/api/v1/categories', ['name' => 'Fuel', 'type' => 'expense', 'color' => 'red'])
        ->assertUnprocessable()->assertJsonValidationErrors('color');
});

it('updates the name and colour but not the type', function () {
    $mine = Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);

    $this->putJson("/api/v1/categories/{$mine->id}", ['name' => 'Animals', 'type' => 'income', 'color' => '#EC4899'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Animals')
        ->assertJsonPath('data.type', 'expense')
        ->assertJsonPath('data.color', '#EC4899');
});

it('forbids changing built-in or other users categories', function () {
    $system = Category::create(['name' => 'Groceries', 'type' => 'expense']);
    $theirs = Category::create(['user_id' => User::factory()->create()->id, 'name' => 'Theirs', 'type' => 'expense']);

    foreach ([$system, $theirs] as $category) {
        $this->putJson("/api/v1/categories/{$category->id}", ['name' => 'Hacked'])->assertForbidden();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();
    }
});

it('deletes an own category and uncategorises its transactions', function () {
    $mine = Category::create(['user_id' => $this->user->id, 'name' => 'Pets', 'type' => 'expense']);
    $transaction = Transaction::create([
        'user_id' => $this->user->id,
        'account_id' => $this->account->id,
        'category_id' => $mine->id,
        'type' => 'expense',
        'amount' => 10,
        'occurred_on' => '2026-11-10',
    ]);
    $this->user->budgets()->create(['category_id' => $mine->id, 'amount' => 100]);

    $this->deleteJson("/api/v1/categories/{$mine->id}")->assertNoContent();

    expect(Category::find($mine->id))->toBeNull()
        ->and($transaction->fresh()->category_id)->toBeNull()
        ->and($this->user->budgets()->count())->toBe(0);
});
