<?php

namespace App\Modules\Products\Http\Controllers;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Modules\Products\Actions\BuildProductJsonLd;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductController extends Controller
{
    /**
     * @var list<string>
     */
    private const array SORTS = ['newest', 'price_asc', 'price_desc'];

    public function index(Request $request): View
    {
        $categorySlug = $request->string('category')->toString();

        $query = Product::query()->published();

        if ($categorySlug !== '') {
            $activeCategory = ProductCategory::query()->published()->where('slug', $categorySlug)->first();

            $query->whereIn('category_id', $activeCategory !== null ? $this->categoryIdsFor($activeCategory) : [-1]);
        }

        $sort = $this->resolveSort($request);

        return view('products::index', [
            'categories' => $this->rootCategories(),
            'products' => $this->applySort($query, $sort)->paginate(12)->withQueryString(),
            'activeCategory' => $categorySlug,
            'sort' => $sort,
        ]);
    }

    public function category(string $slug, Request $request): View
    {
        $category = ProductCategory::query()->published()->where('slug', $slug)->firstOrFail();

        $sort = $this->resolveSort($request);

        $query = Product::query()->published()->whereIn('category_id', $this->categoryIdsFor($category));

        return view('products::category', [
            'category' => $category,
            'products' => $this->applySort($query, $sort)->paginate(12)->withQueryString(),
            'sort' => $sort,
        ]);
    }

    public function show(string $slug, BuildProductJsonLd $buildJsonLd): View
    {
        $product = Product::query()->published()->with(['category', 'images'])->where('slug', $slug)->firstOrFail();

        // Dùng display_category (đã ẩn danh mục nháp/xoá mềm), không phải
        // category_id thô — sản phẩm thuộc danh mục nháp không được lấy "cùng
        // danh mục" theo danh mục đó (coi như chưa phân loại).
        $relatedProducts = $product->display_category !== null
            ? Product::query()->published()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->take(4)
                ->get()
            : collect();

        return view('products::show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'productJsonLd' => $buildJsonLd->handle($product),
        ]);
    }

    /**
     * Danh mục gốc để làm bộ lọc ngoài web — danh mục con có cha đã bị xoá
     * mềm (quan hệ `parent()` tự trả `null`, SoftDeletes áp global scope lên
     * quan hệ) HOẶC cha đang ở trạng thái Nháp (cần check tường minh, nháp
     * không bị global scope che) đều coi như gốc.
     *
     * @return Collection<int, ProductCategory>
     */
    private function rootCategories(): Collection
    {
        return ProductCategory::query()->published()->with('parent')->get()
            ->filter(fn (ProductCategory $category): bool => $category->parent === null
                || $category->parent->status !== PublishStatus::Published)
            ->values();
    }

    /**
     * ID của 1 danh mục; nếu là danh mục GỐC thì gộp luôn ID các danh mục con
     * đã xuất bản — trang danh mục cha hiện cả sản phẩm của danh mục con.
     *
     * @return list<int>
     */
    private function categoryIdsFor(ProductCategory $category): array
    {
        if ($category->parent !== null) {
            return [$category->id];
        }

        return [$category->id, ...$category->children()->published()->pluck('id')->all()];
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->string('sort')->toString();

        return in_array($sort, self::SORTS, true) ? $sort : 'newest';
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        // COALESCE(sale_price, price) = giá thực bán; "is null"/so sánh đều
        // là SQL chuẩn ANSI, chạy đúng cả SQLite và MySQL (STANDARDS.md).
        return match ($sort) {
            'price_asc' => $query->orderByRaw('coalesce(sale_price, price) is null')->orderByRaw('coalesce(sale_price, price) asc'),
            'price_desc' => $query->orderByRaw('coalesce(sale_price, price) is null')->orderByRaw('coalesce(sale_price, price) desc'),
            default => $query->latest(),
        };
    }
}
