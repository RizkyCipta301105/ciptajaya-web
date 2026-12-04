<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSubcategoryRequest;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class SubcategoryController extends Controller
{
    public function store(SaveSubcategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $category->subcategories()->create([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('success', 'Subkategori berhasil ditambahkan.');
    }

    public function update(SaveSubcategoryRequest $request, Subcategory $subcategory): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $subcategory->update([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name'], $subcategory->id),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.categories.edit', $subcategory->category_id)
            ->with('success', "Subkategori {$subcategory->name} berhasil diperbarui.");
    }

    public function destroy(Subcategory $subcategory): RedirectResponse
    {
        $categoryId = $subcategory->category_id;
        $subcategory->delete();

        return redirect()
            ->route('admin.categories.edit', $categoryId)
            ->with('success', 'Subkategori telah dihapus.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'subkategori';
        $slug = $base;
        $counter = 2;

        while (Subcategory::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
