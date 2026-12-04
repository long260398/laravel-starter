<?php

namespace App\Modules\Products\Policies;

use App\Models\User;
use App\Modules\Products\Models\ProductImage;

/**
 * ProductImage không có SoftDeletes (xem model) nên không có restore/forceDelete
 * — delete() thường đã là hành động cuối cùng khi gỡ một ảnh phụ khỏi sản phẩm.
 */
class ProductImagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ProductImage $image): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ProductImage $image): bool
    {
        return true;
    }

    public function delete(User $user, ProductImage $image): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
