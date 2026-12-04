@if ($products->isNotEmpty())
    <section data-reveal data-theme-view="spa-natural:products.home-section" class="mx-auto max-w-6xl px-4 py-14">
        <p class="text-sm font-medium uppercase tracking-wide text-earth">Sản phẩm</p>
        <h2 class="mt-3 font-serif text-3xl font-semibold text-ink">Sản phẩm nổi bật</h2>

        <div class="mt-10 grid gap-10 sm:grid-cols-2 md:grid-cols-3">
            @foreach ($products as $product)
                @include('products::components.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
@endif
