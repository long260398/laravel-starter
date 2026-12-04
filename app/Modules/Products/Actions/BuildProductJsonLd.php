<?php

namespace App\Modules\Products\Actions;

use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Models\Product;

class BuildProductJsonLd
{
    /**
     * Dựng mảng schema.org Product cho trang chi tiết sản phẩm. Trả về mảng
     * PHP thuần — nơi gọi (view) chỉ `@json(...)` nó, không tự nối chuỗi JSON
     * (cùng quy ước với App\Actions\BuildPostJsonLd).
     *
     * `offers` chỉ xuất hiện khi có giá CÔNG KHAI thật (price khác null) và
     * tình trạng kho khác "Liên hệ" — "Liên hệ" nghĩa là giá/tình trạng chưa
     * chốt, không nên quảng cáo offer cho công cụ tìm kiếm.
     *
     * @return array<string, mixed>
     */
    public function handle(Product $product): array
    {
        $url = route('products.show', $product->slug);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->short_description ?: str($product->content)->stripTags()->squish()->limit(160)->toString(),
            'image' => $product->image !== null ? [public_file_url($product->image)] : [],
            'url' => $url,
        ];

        if ($product->sku !== null) {
            $data['sku'] = $product->sku;
        }

        if ($product->price !== null && $product->stock_status !== StockStatus::ContactRequired) {
            $data['offers'] = [
                '@type' => 'Offer',
                'price' => (string) $product->effective_price,
                'priceCurrency' => 'VND',
                'url' => $url,
                'availability' => match ($product->stock_status) {
                    StockStatus::Available => 'https://schema.org/InStock',
                    StockStatus::OutOfStock => 'https://schema.org/OutOfStock',
                    StockStatus::PreOrder => 'https://schema.org/PreOrder',
                    StockStatus::ContactRequired => 'https://schema.org/LimitedAvailability',
                },
            ];
        }

        return $data;
    }
}
