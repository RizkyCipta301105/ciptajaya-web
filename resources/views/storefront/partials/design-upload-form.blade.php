{{-- Form unggah file desain per item. Variabel: $order, $item, $label --}}
@can('uploadFile', $order)
    <form method="POST" action="{{ route('orders.items.upload', [$order, $item]) }}" enctype="multipart/form-data" class="flex flex-col gap-2 sm:flex-row sm:items-center">
        @csrf
        <label for="upload-item-{{ $item->id }}" class="sr-only">{{ $label }} untuk {{ $item->product_name }}</label>
        <input
            id="upload-item-{{ $item->id }}"
            type="file"
            name="design_file"
            accept=".pdf,.jpg,.jpeg,.png,.zip,.rar"
            required
            class="min-h-11 flex-1 text-xs text-stone-700 file:mr-2 file:min-h-11 file:rounded-lg file:border-0 file:bg-ink file:px-3 file:text-xs file:font-bold file:text-white file:cursor-pointer"
        >
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-magenta px-4 text-xs font-bold text-white hover:bg-magenta-deep cursor-pointer">
            {{ $label }}
        </button>
    </form>
@endcan
