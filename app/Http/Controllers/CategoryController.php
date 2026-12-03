<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const DEFAULT_COLOR = '#64748B';

    public function index(Request $request): View
    {
        $categories = Category::availableTo($request->user()->id)
            ->withUserUsage($request->user()->id)
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $request->user()->categories()->create([
            'name' => $request->validated('name'),
            'type' => $request->validated('type'),
            'color' => $request->validated('color') ?? self::DEFAULT_COLOR,
        ]);

        return redirect()->route('categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $category->update([
            'name' => $request->validated('name'),
            'color' => $request->validated('color') ?? $category->color ?? self::DEFAULT_COLOR,
        ]);

        return redirect()->route('categories.index')->with('status', 'Category updated.');
    }

    /**
     * Transactions and recurring schedules keep existing but become uncategorised; budgets and smart rules for the
     * category are removed (database foreign keys do this).
     */
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return redirect()->route('categories.index')->with('status', 'Category deleted.');
    }
}
