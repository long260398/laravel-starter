@extends('layouts.app')

@section('content')
    @php
        $seoTitle = ($product->meta_title ?: $product->name).' - '.setting('site_name');
        $seoDescription = $product->meta_description ?: ($product->short_description ?: str($product->content)->stripTags()->squish()->limit(160));
        $ogImageUrl = public_file_url($product->image);
        $hotlineLink = \App\Support\ContactLinks::telLink((string) setting('hotline', ''));
        $zaloLink = \App\Support\ContactLinks::zaloLink((string) setting('zalo_url', ''));
        $galleryImages = collect([$product->image])->filter()->merge($product->images->pluck('image'))->unique();
    @endphp

    <article class="mx-auto max-w-3xl px-4 py-10">
        @if ($product->display_category)
            <a href="{{ route('products.category-show', $product->display_category->slug) }}" class="text-sm text-ink-muted hover:text-accent">
                {{ $product->display_category->name }}
            </a>
        @endif

        <h1 class="mt-1 font-heading text-3xl font-semibold text-ink">{{ $product->name }}</h1>

        @if ($galleryImages->isNotEmpty())
            <div class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ($galleryImages as $image)
                    <a href="{{ public_file_url($image) }}" data-lightbox="product-{{ $product->id }}" data-lightbox-caption="{{ $product->name }}" class="block overflow-hidden rounded-lg">
                        <img src="{{ public_file_url($image) }}" alt="{{ $product->name }}" class="h-40 w-full object-cover" loading="lazy">
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <span class="text-2xl font-semibold text-accent">{{ $product->price_label }}</span>

            @if ($product->discount_percent !== null)
                <del class="text-ink-muted">{{ format_vnd($product->price) }}</del>
                <span class="rounded-full bg-accent/10 px-2 py-0.5 text-sm font-semibold text-accent">-{{ $product->discount_percent }}%</span>
            @endif

            <span class="rounded-full bg-surface-muted px-3 py-1 text-sm text-ink">{{ $product->stock_status->getLabel() }}</span>
        </div>

        @if (! empty($product->specs))
            <table class="mt-6 w-full border-collapse text-sm">
                <tbody>
                    @foreach ($product->specs as $spec)
                        <tr class="border-b border-surface-muted">
                            <th class="w-1/3 py-2 text-left font-medium text-ink">{{ $spec['label'] ?? '' }}</th>
                            <td class="py-2 text-ink-muted">{{ $spec['value'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="prose mt-6 max-w-none text-ink">
            {!! $product->safe_content !!}
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            @if ($hotlineLink)
                <a href="{{ $hotlineLink }}" class="inline-flex items-center gap-2 rounded-md bg-accent px-4 py-2 text-sm font-medium text-surface hover:opacity-90">
                    Gọi đặt hàng
                </a>
            @endif

            @if ($zaloLink)
                <a href="{{ $zaloLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-md bg-surface-muted px-4 py-2 text-sm font-medium text-ink hover:bg-surface">
                    Nhắn Zalo
                </a>
            @endif
        </div>

        <x-module-slot name="product.show.actions" :context="['source' => 'products', 'item' => $product->slug]" />

        @if ($relatedProducts->isNotEmpty())
            <div class="mt-12">
                <h2 class="font-heading text-xl font-semibold text-ink">Sản phẩm cùng danh mục</h2>

                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($relatedProducts as $relatedProduct)
                        @include('products::components.product-card', ['product' => $relatedProduct])
                    @endforeach
                </div>
            </div>
        @endif
    </article>

    <script type="application/ld+json">@json($productJsonLd)</script>
@endsection
