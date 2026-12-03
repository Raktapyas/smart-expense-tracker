<x-layouts.app title="Add category">
    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('categories.store') }}" class="space-y-5">
            @csrf
            @include('categories._form', ['category' => null])
            <div class="flex gap-3">
                <x-button type="submit">Save category</x-button>
                <x-button variant="secondary" :href="route('categories.index')">Cancel</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
