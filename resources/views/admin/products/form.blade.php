@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('header', $product->exists ? 'Edit Produk: ' . $product->name : 'Tambah Produk Baru')

@php
    $isEdit = $product->exists;
    $categorySubMap = $categories->mapWithKeys(fn ($cat) => [
        $cat->id => $cat->subcategories->map(fn ($sub) => ['id' => $sub->id, 'name' => $sub->name])->values(),
    ]);

    $initialVariants = old('variants', $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'name' => $v->name,
        'sku_suffix' => $v->sku_suffix,
        'price_delta' => $v->price_delta,
        'is_default' => $v->is_default,
        'is_active' => $v->is_active,
    ])->values()->all());

    if ($initialVariants === []) {
        $initialVariants = [['id' => '', 'name' => 'Standar', 'sku_suffix' => 'STD', 'price_delta' => 0, 'is_default' => true, 'is_active' => true]];
    }

    $initialTiers = old('price_tiers', $product->priceTiers->map(fn ($t) => [
        'min_qty' => $t->min_qty,
        'max_qty' => $t->max_qty,
        'unit_price' => $t->unit_price,
    ])->values()->all());

    if ($initialTiers === []) {
        $initialTiers = [['min_qty' => 1, 'max_qty' => null, 'unit_price' => $product->base_price ?: 10000]];
    }

    $initialFinishings = old('finishing_options', $product->finishingOptions->map(fn ($f) => [
        'group_name' => $f->group_name,
        'name' => $f->name,
        'price_type' => $f->price_type,
        'price' => $f->price,
        'is_default' => $f->is_default,
    ])->values()->all());
@endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.products.index') }}" class="inline-flex min-h-11 items-center text-xs font-bold text-ink underline underline-offset-4 hover:text-magenta">
            Kembali ke daftar produk
        </a>
    </div>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
        enctype="multipart/form-data"
        x-data="{
            loading: false,
            categoryId: @js((int) old('category_id', $product->category_id ?: ($categories->first()?->id ?? 0))),
            subcategoryId: @js((string) old('subcategory_id', $product->subcategory_id ?? '')),
            subcategoriesByCat: @js($categorySubMap),
            pricingType: @js(old('pricing_type', $product->pricing_type ?: 'satuan')),
            variants: @js(array_values($initialVariants)),
            tiers: @js(array_values($initialTiers)),
            finishings: @js(array_values($initialFinishings)),
            get availableSubcategories() {
                return this.subcategoriesByCat[this.categoryId] || [];
            },
            addVariant() {
                this.variants.push({ id: '', name: '', sku_suffix: '', price_delta: 0, is_default: false, is_active: true });
            },
            addTier() {
                this.tiers.push({ min_qty: 10, max_qty: '', unit_price: 0 });
            },
            addFinishing() {
                this.finishings.push({ group_name: 'Finishing', name: '', price_type: 'per_unit', price: 0, is_default: false });
            }
        }"
        x-on:submit="loading = true"
        x-on:pageshow.window="loading = false"
        class="space-y-6"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        {{-- Informasi Utama --}}
        <section class="rounded-lg border border-stone-300 bg-white p-5">
            <h2 class="border-b-2 border-ink pb-2.5 text-base font-black text-ink">1. Informasi dasar produk</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-xs font-bold text-stone-700">Nama produk *</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div>
                    <label for="slug" class="block text-xs font-bold text-stone-700">Slug URL (opsional)</label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Otomatis dari nama" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div>
                    <label for="sku" class="block text-xs font-bold text-stone-700">SKU *</label>
                    <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="category_id" class="block text-xs font-bold text-stone-700">Kategori *</label>
                        <select id="category_id" name="category_id" x-model.number="categoryId" @change="subcategoryId = ''" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="subcategory_id" class="block text-xs font-bold text-stone-700">Subkategori</label>
                        <select id="subcategory_id" name="subcategory_id" x-model="subcategoryId" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                            <option value="">Tanpa subkategori</option>
                            <template x-for="sub in availableSubcategories" :key="sub.id">
                                <option :value="String(sub.id)" x-text="sub.name" :selected="String(sub.id) === String(subcategoryId)"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="pricing_type" class="block text-xs font-bold text-stone-700">Tipe perhitungan harga *</label>
                    <select id="pricing_type" name="pricing_type" x-model="pricingType" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                        <option value="satuan">Satuan (pcs / lembar / box)</option>
                        <option value="meteran">Meteran (m&sup2;)</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="unit_label" class="block text-xs font-bold text-stone-700">Label satuan *</label>
                        <input id="unit_label" type="text" name="unit_label" value="{{ old('unit_label', $product->unit_label) }}" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="base_price" class="block text-xs font-bold text-stone-700">Harga dasar (Rp) *</label>
                        <input id="base_price" type="number" min="0" name="base_price" value="{{ old('base_price', $product->base_price) }}" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="min_order" class="block text-xs font-bold text-stone-700">Min. pesanan *</label>
                        <input id="min_order" type="number" min="1" name="min_order" value="{{ old('min_order', $product->min_order ?? 1) }}" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="lead_time_days" class="block text-xs font-bold text-stone-700">Estimasi (hari, 0 = bisa ditunggu) *</label>
                        <input id="lead_time_days" type="number" min="0" name="lead_time_days" value="{{ old('lead_time_days', $product->lead_time_days ?? 1) }}" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="sort_order" class="block text-xs font-bold text-stone-700">Urutan</label>
                        <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $product->sort_order ?? 0) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                </div>

                <div x-show="pricingType === 'meteran'" style="display: none;" class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="min_length" class="block text-xs font-bold text-stone-700">Min. panjang (m)</label>
                        <input id="min_length" type="number" step="0.1" name="min_length" value="{{ old('min_length', $product->min_length ?? 0.5) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="min_width" class="block text-xs font-bold text-stone-700">Min. lebar (m)</label>
                        <input id="min_width" type="number" step="0.1" name="min_width" value="{{ old('min_width', $product->min_width ?? 0.5) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                    <div>
                        <label for="min_area" class="block text-xs font-bold text-stone-700">Min. luas (m&sup2;)</label>
                        <input id="min_area" type="number" step="0.1" name="min_area" value="{{ old('min_area', $product->min_area ?? 1.0) }}" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label for="short_description" class="block text-xs font-bold text-stone-700">Deskripsi singkat</label>
                    <input id="short_description" type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="block text-xs font-bold text-stone-700">Deskripsi lengkap *</label>
                    <textarea id="description" name="description" rows="3" required class="mt-1 w-full rounded-lg border border-stone-400 bg-white px-3 py-2 text-sm">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label for="file_guidelines" class="block text-xs font-bold text-stone-700">Panduan file desain</label>
                    <input id="file_guidelines" type="text" name="file_guidelines" value="{{ old('file_guidelines', $product->file_guidelines) }}" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-3 text-sm">
                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-1 border-t border-dashed border-stone-300 pt-3 sm:col-span-2">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
                        Produk aktif (tampil di toko)
                    </label>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                        Tampilkan di produk unggulan
                    </label>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="is_partner_made" value="1" @checked(old('is_partner_made', $product->is_partner_made))>
                        Dikerjakan mitra (pesanan wajib DP {{ \App\Models\Order::DOWN_PAYMENT_PERCENT }}%)
                    </label>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="hidden" name="requires_design_file" value="0">
                        <input type="checkbox" name="requires_design_file" value="1" @checked(old('requires_design_file', $product->requires_design_file ?? true))>
                        Butuh file desain dari pelanggan (matikan untuk barang ATK)
                    </label>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="counts_pdf_pages" value="1" @checked(old('counts_pdf_pages', $product->counts_pdf_pages))>
                        Jumlah lembar dihitung dari halaman PDF (untuk print dokumen per lembar)
                    </label>
                </div>
            </div>
        </section>

        {{-- Foto Utama & Galeri --}}
        <section class="rounded-lg border border-stone-300 bg-white p-5">
            <h2 class="border-b-2 border-ink pb-2.5 text-base font-black text-ink">2. Foto utama &amp; galeri (JPG, PNG, WebP)</h2>

            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="thumbnail_file" class="block text-xs font-bold text-stone-700">Foto utama (maks. 4 MB)</label>
                    <input id="thumbnail_file" type="file" name="thumbnail_file" accept=".jpg,.jpeg,.png,.webp" class="mt-1.5 block min-h-11 w-full py-3 text-xs">
                    @if ($product->thumbnail)
                        <img src="{{ $product->thumbnail }}" alt="Pratinjau foto utama {{ $product->name }}" width="96" height="96" class="mt-3 h-24 w-24 rounded-md border border-stone-300 object-cover">
                    @endif
                </div>

                <div>
                    <label for="gallery_files" class="block text-xs font-bold text-stone-700">Tambah foto galeri (bisa banyak)</label>
                    <input id="gallery_files" type="file" name="gallery_files[]" multiple accept=".jpg,.jpeg,.png,.webp" class="mt-1.5 block min-h-11 w-full py-3 text-xs">
                    @if (! empty($product->gallery))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ((array) $product->gallery as $img)
                                <label class="flex flex-col items-center gap-1 rounded-md border border-stone-300 p-1.5 text-xs">
                                    <img src="{{ $img }}" alt="Foto galeri {{ $product->name }}" width="56" height="56" class="h-14 w-14 rounded-xs object-cover">
                                    <span class="inline-flex min-h-8 items-center gap-1"><input type="checkbox" name="remove_gallery[]" value="{{ $img }}"> Hapus</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Varian Bahan --}}
        <section class="rounded-lg border border-stone-300 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink pb-2.5">
                <h2 class="text-base font-black text-ink">3. Varian bahan &amp; selisih harga</h2>
                <button type="button" @click="addVariant()" class="inline-flex h-11 shrink-0 items-center rounded-lg border border-ink bg-white px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">
                    Tambah varian
                </button>
            </div>

            <div class="mt-4 space-y-3">
                <template x-for="(variant, idx) in variants" :key="idx">
                    <div class="grid items-end gap-3 rounded-lg border border-stone-300 bg-paper/60 p-3 sm:grid-cols-12">
                        <input type="hidden" :name="`variants[${idx}][id]`" :value="variant.id">
                        <div class="sm:col-span-4">
                            <label :for="`variant-name-${idx}`" class="block text-xs font-bold text-stone-700">Nama bahan *</label>
                            <input :id="`variant-name-${idx}`" type="text" :name="`variants[${idx}][name]`" x-model="variant.name" placeholder="Contoh: Art Paper 150 gsm" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label :for="`variant-sku-${idx}`" class="block text-xs font-bold text-stone-700">Akhiran SKU</label>
                            <input :id="`variant-sku-${idx}`" type="text" :name="`variants[${idx}][sku_suffix]`" x-model="variant.sku_suffix" placeholder="STD" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label :for="`variant-delta-${idx}`" class="block text-xs font-bold text-stone-700">Selisih Rp (+/-)</label>
                            <input :id="`variant-delta-${idx}`" type="number" :name="`variants[${idx}][price_delta]`" x-model.number="variant.price_delta" placeholder="0" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="flex items-center justify-between gap-2 sm:col-span-3">
                            <label class="inline-flex min-h-11 min-w-11 items-center gap-1.5 text-xs font-semibold">
                                <input type="checkbox" :name="`variants[${idx}][is_default]`" value="1" x-model="variant.is_default"> Standar
                            </label>
                            <input type="hidden" :name="`variants[${idx}][is_active]`" value="1">
                            <button type="button" @click="variants.splice(idx, 1)" x-show="variants.length > 1" class="inline-flex h-11 items-center px-2 text-xs font-bold text-magenta-deep hover:underline cursor-pointer">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Tabel Harga Grosir Berjenjang --}}
        <section class="rounded-lg border border-stone-300 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink pb-2.5">
                <h2 class="text-base font-black text-ink">4. Harga grosir berjenjang</h2>
                <button type="button" @click="addTier()" class="inline-flex h-11 shrink-0 items-center rounded-lg border border-ink bg-white px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">
                    Tambah jenjang
                </button>
            </div>

            <div class="mt-4 space-y-3">
                <template x-for="(tier, idx) in tiers" :key="idx">
                    <div class="grid items-end gap-3 rounded-lg border border-stone-300 bg-paper/60 p-3 sm:grid-cols-10">
                        <div class="sm:col-span-3">
                            <label :for="`tier-min-${idx}`" class="block text-xs font-bold text-stone-700">Min. jumlah/luas *</label>
                            <input :id="`tier-min-${idx}`" type="number" min="1" :name="`price_tiers[${idx}][min_qty]`" x-model.number="tier.min_qty" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label :for="`tier-max-${idx}`" class="block text-xs font-bold text-stone-700">Maks. (kosong = tanpa batas)</label>
                            <input :id="`tier-max-${idx}`" type="number" min="1" :name="`price_tiers[${idx}][max_qty]`" x-model="tier.max_qty" class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label :for="`tier-price-${idx}`" class="block text-xs font-bold text-stone-700">Harga per unit (Rp) *</label>
                            <input :id="`tier-price-${idx}`" type="number" min="0" :name="`price_tiers[${idx}][unit_price]`" x-model.number="tier.unit_price" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="text-right sm:col-span-1">
                            <button type="button" @click="tiers.splice(idx, 1)" x-show="tiers.length > 1" class="inline-flex h-11 items-center px-2 text-xs font-bold text-magenta-deep hover:underline cursor-pointer">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Opsi Finishing --}}
        <section class="rounded-lg border border-stone-300 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-ink pb-2.5">
                <h2 class="text-base font-black text-ink">5. Opsi finishing</h2>
                <button type="button" @click="addFinishing()" class="inline-flex h-11 shrink-0 items-center rounded-lg border border-ink bg-white px-3 text-xs font-bold text-ink hover:bg-ink hover:text-white cursor-pointer">
                    Tambah finishing
                </button>
            </div>

            <div class="mt-4 space-y-3">
                <p x-show="finishings.length === 0" class="text-xs text-stone-600">Belum ada opsi finishing untuk produk ini. Tekan Tambah finishing bila diperlukan.</p>
                <template x-for="(opt, idx) in finishings" :key="idx">
                    <div class="grid items-end gap-3 rounded-lg border border-stone-300 bg-paper/60 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-3">
                            <label :for="`fin-group-${idx}`" class="block text-xs font-bold text-stone-700">Grup *</label>
                            <input :id="`fin-group-${idx}`" type="text" :name="`finishing_options[${idx}][group_name]`" x-model="opt.group_name" placeholder="Laminasi" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label :for="`fin-name-${idx}`" class="block text-xs font-bold text-stone-700">Nama opsi *</label>
                            <input :id="`fin-name-${idx}`" type="text" :name="`finishing_options[${idx}][name]`" x-model="opt.name" placeholder="Doff / Glossy" required class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label :for="`fin-type-${idx}`" class="block text-xs font-bold text-stone-700">Tipe biaya</label>
                            <select :id="`fin-type-${idx}`" :name="`finishing_options[${idx}][price_type]`" x-model="opt.price_type" class="mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2 text-xs">
                                <option value="per_unit">Per unit</option>
                                <option value="per_area">Per m&sup2;</option>
                                <option value="flat">Flat</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label :for="`fin-price-${idx}`" class="block text-xs font-bold text-stone-700">Biaya (Rp) *</label>
                            <input :id="`fin-price-${idx}`" type="number" min="0" :name="`finishing_options[${idx}][price]`" x-model.number="opt.price" required class="tabular mt-1 h-11 w-full rounded-lg border border-stone-400 bg-white px-2.5 text-xs">
                        </div>
                        <div class="flex items-center justify-between gap-2 sm:col-span-2">
                            <label class="inline-flex min-h-11 min-w-11 items-center gap-1 text-xs font-semibold">
                                <input type="checkbox" :name="`finishing_options[${idx}][is_default]`" value="1" x-model="opt.is_default"> Standar
                            </label>
                            <button type="button" @click="finishings.splice(idx, 1)" class="inline-flex h-11 items-center px-2 text-xs font-bold text-magenta-deep hover:underline cursor-pointer">Hapus</button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('admin.products.index') }}" class="inline-flex h-11 items-center rounded-lg border border-stone-400 bg-white px-4 text-xs font-bold text-stone-700 hover:border-ink hover:text-ink">Batal</a>
            <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading" class="inline-flex h-11 items-center justify-center rounded-lg bg-magenta px-6 text-sm font-bold text-white hover:bg-magenta-deep disabled:opacity-70 cursor-pointer">
                <span x-show="! loading">{{ $isEdit ? 'Simpan perubahan produk' : 'Simpan produk baru' }}</span>
                <span x-show="loading" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
@endsection
