@php
    $category = $category ?? null;
    $palette = ['#10B981', '#3B82F6', '#8B5CF6', '#F97316', '#EC4899', '#EAB308', '#06B6D4', '#64748B'];
    $currentColor = old('color', $category?->color ?? $palette[0]);
@endphp

<x-input label="Name" name="name" :value="$category?->name" required autofocus placeholder="e.g. Pets, Tuition, Fuel" />

@if ($category)
    <p class="rounded-xl border border-line bg-surface-2 px-4 py-3 text-sm text-muted">
        Type: <span class="font-medium text-ink">{{ $category->type->label() }}</span>
        (the type cannot be changed)
    </p>
@else
    <x-select label="Type" name="type" :options="['expense' => 'Expense', 'income' => 'Income']" selected="expense" />
@endif

<div>
    <span class="mb-1.5 block text-sm font-medium text-muted">Colour</span>
    <div class="flex flex-wrap gap-3">
        @foreach ($palette as $c)
            <label class="cursor-pointer">
                <input type="radio" name="color" value="{{ $c }}" class="peer sr-only" @checked($currentColor === $c)>
                <span class="block size-8 rounded-full ring-ink ring-offset-2 ring-offset-surface peer-checked:ring-2 peer-focus-visible:ring-2" style="background: {{ $c }}"></span>
            </label>
        @endforeach
    </div>
    @error('color')
        <p class="mt-1.5 text-sm text-expense">{{ $message }}</p>
    @enderror
</div>
