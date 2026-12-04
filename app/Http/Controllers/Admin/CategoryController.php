<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount(['subcategories', 'products'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['icon' => 'printer', 'sort_order' => 0, 'is_active' => true]),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name']),
            'icon' => $data['icon'] ?? 'printer',
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('success', "Kategori {$category->name} berhasil dibuat.");
    }

    public function edit(Category $category): View
    {
        $category->load('subcategories');

        return view('admin.categories.form', [
            'category' => $category,
        ]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $category->update([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name'], $category->id),
            'icon' => $data['icon'] ?? 'printer',
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori {$name} telah dihapus.");
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $counter = 2;

        while (Category::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
