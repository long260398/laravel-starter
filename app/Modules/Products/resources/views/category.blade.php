@extends('layouts.app')

@section('content')
    @php
        $seoTitle = $category->name.' - '.setting('site_name');
        $seoDescription = $category->description;
        $sorts = ['newest' => 'Mới nhất', 'price_asc' => 'Giá tăng', 'price_desc' => 'Giá giảm'];
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10">
        <a href="{{ route('products.index') }}" class="text-sm text-accent hover:underline">&larr; Sản phẩm</a>

        <h1 class="mt-2 font-heading text-2xl font-semibold text-ink">{{ $category->name }}</h1>

        @if ($category->description)
            <p class="mt-2 text-sm text-ink-muted">{{ $category->description }}</p>
        @endif

        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            @foreach ($sorts as $value => $label)
                <a
                    href="{{ route('products.category-show', ['slug' => $category->slug, 'sort' => $value]) }}"
                    class="{{ $sort === $value ? 'font-semibold text-accent' : 'text-ink-muted hover:text-accent' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($products->isEmpty())
            <p class="mt-6 text-sm text-ink-muted">Chưa có sản phẩm nào trong danh mục này.</p>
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
