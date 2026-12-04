<article class="flex flex-col overflow-hidden rounded-lg border border-surface-muted bg-surface">
    <a href="{{ route('products.show', $product->slug) }}" class="block">
        @if ($product->image)
            <img src="{{ public_file_url($product->image) }}" alt="{{ $product->name }}" class="h-48 w-full object-cover" loading="lazy">
        @else
            <div class="flex h-48 w-full items-center justify-center bg-surface-muted text-sm text-ink-muted" aria-hidden="true">
                Chưa có ảnh
            </div>
        @endif

        <div class="p-4">
            <h3 class="font-heading text-lg font-semibold text-ink">{{ $product->name }}</h3>

            @if ($product->short_description)
                <p class="mt-2 text-sm text-ink-muted">{{ $product->short_description }}</p>
            @endif

            <div class="mt-3 flex items-center justify-between text-sm">
                <span class="font-medium text-accent">
                    {{ $product->price_label }}

                    @if ($product->discount_percent !== null)
                        <del class="ml-1 font-normal text-ink-muted">{{ format_vnd($product->price) }}</del>
                        <span class="ml-1 rounded-full bg-accent/10 px-2 py-0.5 text-xs font-semibold text-accent">-{{ $product->discount_percent }}%</span>
                    @endif
                </span>

                <span class="text-xs text-ink-muted">{{ $product->stock_status->getLabel() }}</span>
            </div>
        </div>
    </a>
</article>
