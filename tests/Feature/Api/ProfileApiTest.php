<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

it('requires a token for the settings endpoints', function () {
    $this->patchJson('/api/v1/user', ['name' => 'x', 'email' => 'x@example.com'])->assertUnauthorized();
    $this->putJson('/api/v1/user/password', [])->assertUnauthorized();
    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertUnauthorized();
});

it('updates the profile and lowercases the email', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->patchJson('/api/v1/user', ['name' => 'New Name', 'email' => ' NEW@Example.com '])
        ->assertOk()
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.email', 'new@example.com');

    expect($user->fresh()->email)->toBe('new@example.com');
});

it('allows keeping your own email but rejects someone elses', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    Sanctum::actingAs($user);

    $this->patchJson('/api/v1/user', ['name' => 'Same', 'email' => $user->email])->assertOk();

    $this->patchJson('/api/v1/user', ['name' => 'Same', 'email' => $other->email])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->patchJson('/api/v1/user', ['name' => '', 'email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email']);
});

it('changes the password and signs out the other devices only', function () {
    $user = User::factory()->create();
    $phone = $user->createToken('Phone')->plainTextToken;
    $user->createToken('Tablet');

    $this->withToken($phone)->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertOk()->assertJson(['message' => 'Password updated.']);

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1)
        ->and($user->tokens()->first()->name)->toBe('Phone');
});

it('lets you sign in with the new password', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertOk();

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'new-password-123',
        'device_name' => 'Pixel',
    ])->assertOk();
});

it('rejects a wrong current password, a mismatch and an unchanged password', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson('/api/v1/user/password', [
        'current_password' => 'wrong-password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

    $this->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'new-password-123',
        'password_confirmation' => 'something-else-123',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('deletes the account and all its data but nobody elses', function () {
    $system = Category::create(['name' => 'System', 'type' => 'expense']);

    $user = User::factory()->create();
    $user->createToken('Phone');
    $account = $user->accounts()->create(['name' => 'Main', 'type' => 'bank', 'opening_balance' => 0]);
    $mine = Category::create(['user_id' => $user->id, 'name' => 'Mine', 'type' => 'expense']);
    Transaction::create([
        'user_id' => $user->id,
        'account_id' => $account->id,
        'category_id' => $mine->id,
        'type' => 'expense',
        'amount' => 10,
        'occurred_on' => '2026-11-01',
    ]);
    $user->budgets()->create(['category_id' => $mine->id, 'amount' => 100]);
    $user->categoryRules()->create(['keyword' => 'shop', 'category_id' => $mine->id]);
    $user->recurringTransactions()->create([
        'account_id' => $account->id,
        'type' => 'expense',
        'amount' => 5,
        'frequency' => 'monthly',
        'starts_on' => '2026-12-01',
        'next_run_on' => '2026-12-01',
    ]);

    $other = User::factory()->create();
    $other->createToken('Their phone');
    $otherAccount = $other->accounts()->create(['name' => 'Theirs', 'type' => 'bank', 'opening_balance' => 0]);

    Sanctum::actingAs($user);

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect(User::find($user->id))->toBeNull()
        ->and(Account::where('user_id', $user->id)->count())->toBe(0)
        ->and(Transaction::where('user_id', $user->id)->count())->toBe(0)
        ->and(Budget::where('user_id', $user->id)->count())->toBe(0)
        ->and(CategoryRule::where('user_id', $user->id)->count())->toBe(0)
        ->and(RecurringTransaction::where('user_id', $user->id)->count())->toBe(0)
        ->and(Category::where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count())->toBe(0)
        ->and(Category::find($system->id))->not->toBeNull()
        ->and(User::find($other->id))->not->toBeNull()
        ->and(Account::find($otherAccount->id))->not->toBeNull()
        ->and($other->tokens()->count())->toBe(1);
});

it('refuses to delete the account with a wrong or missing password', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->deleteJson('/api/v1/user', ['password' => 'wrong-password'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->deleteJson('/api/v1/user', [])
        ->assertUnprocessable()->assertJsonValidationErrors('password');

    expect(User::find($user->id))->not->toBeNull();
});

it('also removes API tokens when the account is deleted from the website', function () {
    $user = User::factory()->create();
    $user->createToken('Phone');

    $this->actingAs($user)->delete('/settings/account', ['password' => 'password'])->assertRedirect('/login');

    expect(User::find($user->id))->toBeNull()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count())->toBe(0);
});
