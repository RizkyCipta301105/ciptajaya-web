<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBannerRequest;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        $banners = Banner::orderBy('position')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.banners.index', [
            'banners' => $banners,
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.form', [
            'banner' => new Banner([
                'position' => Banner::POSITION_HERO,
                'sort_order' => 1,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(SaveBannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = '/storage/'.$request->file('image')->store('banners', 'public');

        Banner::create([
            'position' => $data['position'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'badge_text' => $data['badge_text'] ?? null,
            'cta_text' => $data['cta_text'] ?? null,
            'cta_url' => $data['cta_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'image_path' => $imagePath,
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil ditambahkan.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
        ]);
    }

    public function update(SaveBannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $banner->image_path;

        if ($request->hasFile('image')) {
            $this->deletePublicUpload($banner->image_path);
            $imagePath = '/storage/'.$request->file('image')->store('banners', 'public');
        }

        $banner->update([
            'position' => $data['position'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'badge_text' => $data['badge_text'] ?? null,
            'cta_text' => $data['cta_text'] ?? null,
            'cta_url' => $data['cta_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
            'image_path' => $imagePath,
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->deletePublicUpload($banner->image_path);
        $banner->delete();

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner telah dihapus.');
    }

    private function deletePublicUpload(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/')) {
            $relative = substr($path, strlen('/storage/'));
            if (Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
        }
    }
}
