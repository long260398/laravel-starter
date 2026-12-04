@extends('layouts.app')

@section('content')
    @php
        $seoTitle = 'Sản phẩm - '.setting('site_name');
        $sorts = ['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng', 'price_desc' => 'Giá giảm'];
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="font-heading text-2xl font-semibold text-ink">Sản phẩm</h1>

        @if ($categories->isNotEmpty())
            <div class="mt-4 flex flex-wrap gap-2">
                <a
                    href="{{ route('products.index', ['sort' => $sort]) }}"
                    class="rounded-full px-3 py-1 text-sm {{ $activeCategory === '' ? 'bg-accent text-surface' : 'bg-surface-muted text-ink' }}"
                >
                    Tất cả
                </a>
                @foreach ($categories as $category)
                    <a
                        href="{{ route('products.index', ['category' => $category->slug, 'sort' => $sort]) }}"
                        class="rounded-full px-3 py-1 text-sm {{ $activeCategory === $category->slug ? 'bg-accent text-surface' : 'bg-surface-muted text-ink' }}"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            @foreach ($sorts as $value => $label)
                <a
                    href="{{ route('products.index', array_filter(['category' => $activeCategory ?: null, 'sort' => $value])) }}"
                    class="{{ $sort === $value ? 'font-semibold text-accent' : 'text-ink-muted hover:text-accent' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($products->isEmpty())
            <p class="mt-6 text-sm text-ink-muted">Chưa có sản phẩm nào.</p>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    @include('products::components.product-card', ['product' => $product])
                @endforeach
            </div>

            <div class="mt-8">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
