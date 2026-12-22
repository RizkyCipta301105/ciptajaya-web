<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBranchRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.branches.index', [
            'branches' => $branches,
        ]);
    }

    public function create(): View
    {
        return view('admin.branches.form', [
            'branch' => new Branch(['sort_order' => 1, 'is_active' => true]),
        ]);
    }

    public function store(SaveBranchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $branch = Branch::create([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name']),
            'city' => $data['city'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'whatsapp' => $this->normalizeWhatsapp((string) $data['whatsapp']),
            'operational_hours' => $data['operational_hours'],
            'google_maps_url' => $data['google_maps_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_main' => $request->boolean('is_main'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.branches.index')
            ->with('success', "Cabang {$branch->name} berhasil ditambahkan.");
    }

    public function edit(Branch $branch): View
    {
        return view('admin.branches.form', [
            'branch' => $branch,
        ]);
    }

    public function update(SaveBranchRequest $request, Branch $branch): RedirectResponse
    {
        $data = $request->validated();
        $slug = trim((string) ($data['slug'] ?? ''));

        $branch->update([
            'name' => $data['name'],
            'slug' => $slug !== '' ? Str::slug($slug) : $this->uniqueSlug($data['name'], $branch->id),
            'city' => $data['city'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'whatsapp' => $this->normalizeWhatsapp((string) $data['whatsapp']),
            'operational_hours' => $data['operational_hours'],
            'google_maps_url' => array_key_exists('google_maps_url', $data) ? ($data['google_maps_url'] ?: null) : $branch->google_maps_url,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_main' => $request->boolean('is_main'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.branches.index')
            ->with('success', "Cabang {$branch->name} berhasil diperbarui.");
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $name = $branch->name;
        $branch->delete();

        return redirect()
            ->route('admin.branches.index')
            ->with('success', "Cabang {$name} telah dihapus.");
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'cabang';
        $slug = $base;
        $counter = 2;

        while (Branch::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function normalizeWhatsapp(string $whatsapp): string
    {
        $digits = (string) preg_replace('/\D+/', '', $whatsapp);
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
