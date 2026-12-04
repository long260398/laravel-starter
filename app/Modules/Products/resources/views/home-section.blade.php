@if ($products->isNotEmpty())
    <section class="mx-auto max-w-6xl px-4 py-10">
        <h2 class="font-heading text-2xl font-semibold text-ink">Sản phẩm nổi bật</h2>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($products as $product)
                @include('products::components.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
@endif
