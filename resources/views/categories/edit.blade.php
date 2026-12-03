<x-layouts.app title="Edit category">
    <x-card class="max-w-xl">
        <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-5">
            @csrf
            @method('PUT')
            @include('categories._form', ['category' => $category])
            <div class="flex gap-3">
                <x-button type="submit">Save changes</x-button>
                <x-button variant="secondary" :href="route('categories.index')">Cancel</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
