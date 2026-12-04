<?php

namespace App\Modules\Products\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StockStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case OutOfStock = 'out_of_stock';
    case PreOrder = 'pre_order';
    case ContactRequired = 'contact_required';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Còn hàng',
            self::OutOfStock => 'Hết hàng',
            self::PreOrder => 'Đặt trước',
            self::ContactRequired => 'Liên hệ',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::OutOfStock => 'danger',
            self::PreOrder => 'warning',
            self::ContactRequired => 'gray',
        };
    }
}
