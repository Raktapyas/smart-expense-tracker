<?php

namespace App\Models;

use App\Enums\CategoryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['user_id', 'parent_id', 'name', 'type', 'icon', 'color'];

    protected function casts(): array
    {
        return ['type' => CategoryType::class];
    }

    /** System defaults (user_id null) plus this user's own categories. */
    public function scopeAvailableTo(Builder $query, int $userId): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId));
    }

    /** Adds this user's own usage counts: transactions_count, budgets_count, rules_count, recurring_count. */
    public function scopeWithUserUsage(Builder $query, int $userId): Builder
    {
        return $query->withCount([
            'transactions as transactions_count' => fn ($q) => $q->where('user_id', $userId),
            'budgets as budgets_count' => fn ($q) => $q->where('user_id', $userId),
            'rules as rules_count' => fn ($q) => $q->where('user_id', $userId),
            'recurringTransactions as recurring_count' => fn ($q) => $q->where('user_id', $userId),
        ]);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(CategoryRule::class);
    }

    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }
}
