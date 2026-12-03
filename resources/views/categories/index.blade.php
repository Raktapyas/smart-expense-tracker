<x-layouts.app title="Categories">
    <div class="mb-6 flex items-center justify-between gap-4">
        <p class="max-w-xl text-sm text-muted">
            Built-in categories are shared by everyone and cannot be changed. Add your own for anything they do not cover.
        </p>
        <x-button :href="route('categories.create')">Add category</x-button>
    </div>

    @foreach (['expense' => 'Expense', 'income' => 'Income'] as $type => $label)
        <x-card class="mb-6">
            <h2 class="mb-4 font-semibold">{{ $label }} categories</h2>
            <ul class="-mx-5 divide-y divide-line">
                @foreach ($categories->filter(fn ($c) => $c->type->value === $type) as $category)
                    @php
                        $note = 'Delete “'.$category->name.'”? ';

                        if ($category->transactions_count > 0 || $category->recurring_count > 0) {
                            $note .= $category->transactions_count.' '.\Illuminate\Support\Str::plural('transaction', $category->transactions_count)
                                .' and '.$category->recurring_count.' recurring '.\Illuminate\Support\Str::plural('schedule', $category->recurring_count)
                                .' will become uncategorised. ';
                        }

                        if ($category->budgets_count + $category->rules_count > 0) {
                            $note .= 'Its '.$category->budgets_count.' '.\Illuminate\Support\Str::plural('budget', $category->budgets_count)
                                .' and '.$category->rules_count.' smart '.\Illuminate\Support\Str::plural('rule', $category->rules_count)
                                .' will be deleted.';
                        }
                    @endphp
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3">
                        <span class="size-3 shrink-0 rounded-full" style="background: {{ $category->color ?? '#64748B' }}"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $category->name }}</p>
                            <p class="text-xs text-muted">
                                {{ $category->user_id === null ? 'Built-in' : 'Yours' }} ·
                                {{ $category->transactions_count }} {{ \Illuminate\Support\Str::plural('transaction', $category->transactions_count) }}
                            </p>
                        </div>
                        @if ($category->user_id !== null)
                            <x-button variant="secondary" :href="route('categories.edit', $category)">Edit</x-button>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                  onsubmit="return confirm(@js(trim($note)))">
                                @csrf
                                @method('DELETE')
                                <x-button variant="secondary" type="submit">Delete</x-button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endforeach
</x-layouts.app>
