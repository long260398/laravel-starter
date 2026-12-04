<?php

namespace App\Filament\Pages\Auth;

use App\Filament\Auth\Responses\AcceptedInviteResponse;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Http\Responses\PasswordResetResponse as DefaultPasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\PasswordReset as PasswordResetEvent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Thay cho `Filament\Auth\Pages\PasswordReset\ResetPassword` mặc định — nhận
 * cả 2 loại link trên CÙNG 1 route (`Filament::getResetPasswordUrl()` luôn
 * trỏ về 1 route cố định theo panel, không phân biệt broker):
 *
 * - Link MỜI (broker 'invites', bảng `invite_tokens` riêng, hạn 48h) — thử
 *   trước; thành công thì tự đăng nhập luôn vào /admin (khác luồng "quên mật
 *   khẩu": user mời lần đầu chưa có gì để mất, tự vào thẳng cho đỡ phải đăng
 *   nhập lại ngay sau khi vừa đặt mật khẩu).
 * - Token không có trong bảng `invite_tokens` (không phải link mời) → thử
 *   tiếp broker mặc định ('users', 60 phút, đúng luồng "Quên mật khẩu",
 *   KHÔNG tự đăng nhập) — hành vi giống hệt `ResetPassword` gốc.
 *
 * KHÔNG gọi `parent::resetPassword()` để rơi về luồng mặc định — làm vậy sẽ
 * chạy lại `rateLimit()`/`isResetPasswordRateLimited()` (vốn đã chạy 1 lần ở
 * đầu method này) thêm 1 lần nữa, khiến 1 lượt bấm của người dùng tốn gấp
 * đôi hạn mức rate limit. Tự lặp lại phần xử lý broker mặc định ở đây (ngắn,
 * không đáng tách thêm 1 trait) để rate-limit chỉ tính đúng 1 lần/lượt bấm.
 */
class AcceptInviteOrResetPassword extends BaseResetPassword
{
    public function resetPassword(): ?PasswordResetResponse
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isResetPasswordRateLimited($this->email)) {
            return null;
        }

        $data = $this->form->getState();
        $data['email'] = $this->email;
        $data['token'] = $this->token;
        $credentials = $this->getCredentialsFromFormData($data);

        $hasPanelAccess = true;

        $status = Password::broker('invites')->reset(
            $credentials,
            function (CanResetPassword|Model|Authenticatable $user) use ($data, &$hasPanelAccess): void {
                if (($user instanceof FilamentUser) && (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()))) {
                    $hasPanelAccess = false;

                    return;
                }

                $user->forceFill([
                    $user->getAuthPasswordName() => Hash::make($data['password']),
                    $user->getRememberTokenName() => Str::random(60),
                ])->save();

                Auth::guard(Filament::getAuthGuard())->login($user);

                event(new PasswordResetEvent($user));
            },
        );

        if ($status === Password::INVALID_TOKEN) {
            return $this->resetViaDefaultBroker($credentials);
        }

        if (! $hasPanelAccess) {
            $status = Password::INVALID_USER;
        }

        if ($status !== Password::PASSWORD_RESET) {
            Notification::make()->title(__($status))->danger()->send();

            return null;
        }

        Notification::make()
            ->title('Đặt mật khẩu thành công')
            ->success()
            ->send();

        return app(AcceptedInviteResponse::class);
    }

    /**
     * Token không thuộc broker 'invites' — coi như luồng "Quên mật khẩu"
     * thật (broker mặc định của panel), không tự đăng nhập, giữ đúng hành vi
     * của `ResetPassword` gốc.
     *
     * @param  array<string, mixed>  $credentials
     */
    private function resetViaDefaultBroker(array $credentials): ?PasswordResetResponse
    {
        $hasPanelAccess = true;

        $status = Password::broker(Filament::getAuthPasswordBroker())->reset(
            $credentials,
            function (CanResetPassword|Model|Authenticatable $user) use ($credentials, &$hasPanelAccess): void {
                if (($user instanceof FilamentUser) && (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()))) {
                    $hasPanelAccess = false;

                    return;
                }

                $user->forceFill([
                    $user->getAuthPasswordName() => Hash::make($credentials['password']),
                    $user->getRememberTokenName() => Str::random(60),
                ])->save();

                event(new PasswordResetEvent($user));
            },
        );

        if (! $hasPanelAccess) {
            $status = Password::INVALID_USER;
        }

        if ($status !== Password::PASSWORD_RESET) {
            Notification::make()->title(__($status))->danger()->send();

            return null;
        }

        Notification::make()->title(__($status))->success()->send();

        return app(DefaultPasswordResetResponse::class);
    }
}
