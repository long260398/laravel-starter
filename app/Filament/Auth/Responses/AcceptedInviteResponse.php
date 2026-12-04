<?php

namespace App\Filament\Auth\Responses;

use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * Khác với `Filament\Auth\Http\Responses\PasswordResetResponse` mặc định
 * (luôn đưa về trang đăng nhập) — link mời đã tự đăng nhập user ngay trong
 * `AcceptInviteOrResetPassword::resetPassword()`, nên đưa thẳng vào trang
 * quản trị, không bắt đăng nhập lại.
 */
class AcceptedInviteResponse implements PasswordResetResponse
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        return redirect()->to(Filament::getUrl());
    }
}
