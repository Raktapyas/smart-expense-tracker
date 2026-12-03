<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    /** Built-in categories (no owner) can never be changed. */
    public function update(User $user, Category $category): bool
    {
        return $category->user_id !== null && (int) $category->user_id === (int) $user->id;
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->update($user, $category);
    }
}
