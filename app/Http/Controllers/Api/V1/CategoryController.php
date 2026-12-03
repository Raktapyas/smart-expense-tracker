<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    private const DEFAULT_COLOR = '#64748B';

    /** Built-in and own categories, each with the signed-in user's own usage counts. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;

        return CategoryResource::collection(
            Category::availableTo($userId)->withUserUsage($userId)->orderBy('type')->orderBy('name')->get()
        );
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = $request->user()->categories()->create([
            'name' => $request->validated('name'),
            'type' => $request->validated('type'),
            'color' => $request->validated('color') ?? self::DEFAULT_COLOR,
        ]);

        return (new CategoryResource($this->withUsage($category, $request->user()->id)))
            ->response()
            ->setStatusCode(201);
    }

    /** Only the name and colour can change; the type is fixed. */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        Gate::authorize('update', $category);

        $category->update([
            'name' => $request->validated('name'),
            'color' => $request->validated('color') ?? $category->color ?? self::DEFAULT_COLOR,
        ]);

        return new CategoryResource($this->withUsage($category, $request->user()->id));
    }

    public function destroy(Category $category): Response
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return response()->noContent();
    }

    private function withUsage(Category $category, int $userId): Category
    {
        return Category::withUserUsage($userId)->findOrFail($category->id);
    }
}
