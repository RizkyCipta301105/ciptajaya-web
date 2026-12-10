{{-- Pilihan file desain di halaman produk. Print dokumen per lembar ($countsPdfPages) menaruh langkah ini sebelum jumlah, karena jumlah lembar diisi dari halaman PDF. --}}
<fieldset class="space-y-3 rounded-xl border border-stone-200 bg-stone-50/70 p-4">
    <legend class="px-1 text-sm font-bold text-stone-900">{{ $stepNumber }}. File yang mau dicetak</legend>

    <div class="grid gap-2.5 sm:grid-cols-2">
        <label
            for="upload-mode-later"
            :class="uploadMode === 'later' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-200 bg-white'"
            class="flex items-start gap-2.5 rounded-xl border p-3 text-xs cursor-pointer"
        >
            <input id="upload-mode-later" type="radio" name="upload_mode" value="later" x-model="uploadMode" class="mt-0.5">
            <div>
                <span class="block font-bold text-stone-900">Upload nanti / kirim via WhatsApp</span>
                <span class="mt-0.5 block text-xs text-stone-500">Bisa langsung lanjut ke keranjang &amp; unggah setelah checkout.</span>
            </div>
        </label>

        <label
            for="upload-mode-now"
            :class="uploadMode === 'now' ? 'border-ink bg-paper ring-1 ring-ink' : 'border-stone-200 bg-white'"
            class="flex items-start gap-2.5 rounded-xl border p-3 text-xs cursor-pointer"
        >
            <input id="upload-mode-now" type="radio" name="upload_mode" value="now" x-model="uploadMode" class="mt-0.5">
            <div>
                <span class="block font-bold text-stone-900">Upload file desain sekarang</span>
                <span class="mt-0.5 block text-xs text-stone-500">
                    PDF, JPG, PNG, ZIP, atau RAR (maks. 50 MB).
                    @if ($countsPdfPages)
                        Halaman PDF langsung dihitung jadi jumlah lembar.
                    @endif
                </span>
            </div>
        </label>
    </div>

    <div x-show="uploadMode === 'now'" style="display: none;" class="rounded-xl border border-dashed border-ink/40 bg-white p-3.5">
        <label for="design_file" class="block text-xs font-semibold text-stone-800">Pilih File Desain</label>
        <input
            id="design_file"
            name="design_file"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png,.zip,.rar"
            @change="onDesignFileChange($event)"
            @if ($countsPdfPages) aria-describedby="pdf-count-status" @endif
            class="mt-1.5 block min-h-11 w-full text-xs text-stone-700 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-ink file:px-3.5 file:text-xs file:font-bold file:text-white file:cursor-pointer hover:file:bg-ink-deep"
        >
        <p class="mt-1 text-xs text-stone-500">Disimpan aman secara privat di server toko. Maksimal 50 MB.</p>

        @if ($countsPdfPages)
            <div id="pdf-count-status" role="status" aria-live="polite" class="mt-2 text-xs">
                <p x-show="pdfStatus === 'counting'" style="display: none;" class="text-stone-700">Menghitung halaman PDF...</p>
                <p x-show="pdfStatus === 'done'" style="display: none;" class="font-semibold text-ink">
                    File ini <span class="tabular" x-text="pdfPages"></span> halaman. Jumlah lembar sudah diisi di langkah berikutnya.
                </p>
                <p x-show="pdfStatus === 'error'" style="display: none;" class="font-semibold text-magenta-deep">
                    Halaman PDF ini tidak bisa dihitung otomatis, mungkin dikunci kata sandi atau filenya rusak. Isi jumlah lembar sendiri.
                </p>
                <p x-show="pdfStatus === 'not_pdf'" style="display: none;" class="text-stone-700">
                    Halaman hanya dihitung otomatis untuk file PDF. Isi jumlah lembar sendiri.
                </p>
            </div>
        @endif
    </div>

    <div>
        <label for="item-notes" class="block text-xs font-semibold text-stone-700">Catatan Cetak (Opsional)</label>
        <textarea
            id="item-notes"
            name="notes"
            rows="2"
            placeholder="{{ $countsPdfPages ? 'Contoh: cetak halaman 1 sampai 5 saja' : 'Contoh: lubang mata ayam tiap 50 cm, potong ikut garis merah...' }}"
            class="mt-1 w-full rounded-lg border border-stone-400 bg-white px-3 py-2 text-xs text-stone-900 focus:border-ink"
        >{{ old('notes') }}</textarea>
    </div>
</fieldset>
