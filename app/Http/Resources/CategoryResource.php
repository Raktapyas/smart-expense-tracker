<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'color' => $this->color,
            'icon' => $this->icon,
            'parent_id' => $this->parent_id,
            'is_custom' => $this->user_id !== null,
            'usage' => $this->when(isset($this->transactions_count), fn () => [
                'transactions' => (int) $this->transactions_count,
                'budgets' => (int) $this->budgets_count,
                'rules' => (int) $this->rules_count,
                'recurring' => (int) $this->recurring_count,
            ]),
        ];
    }
}
