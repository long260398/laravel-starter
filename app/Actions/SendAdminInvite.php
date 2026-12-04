<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\AdminInviteNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use RuntimeException;

/**
 * Gửi (hoặc gửi lại) link mời đặt mật khẩu qua broker 'invites' (xem
 * config/auth.php) — mỗi user chỉ có 1 token mời, tạo token mới tự xoá token
 * cũ (hành vi có sẵn của `PasswordBroker`/`DatabaseTokenRepository`), nên gửi
 * lại link tự làm link trước đó hết hiệu lực.
 */
class SendAdminInvite
{
    public function handle(User $user): void
    {
        $status = Password::broker('invites')->sendResetLink(
            ['email' => $user->email],
            function (User $user, string $token): void {
                Notification::send($user, new AdminInviteNotification($token));
            },
        );

        // `sendResetLink()` không tự ném exception khi bị throttle (60s giữa
        // 2 lần gửi, xem config/auth.php) — chỉ trả status string. Không
        // check ở đây thì bấm "Gửi lại" dồn dập sẽ báo "đã gửi" dù chưa gửi
        // gì, vì callback (và Notification::send) chỉ chạy khi thật sự gửi.
        if ($status !== Password::RESET_LINK_SENT) {
            throw new RuntimeException("Không gửi được link mời: {$status}");
        }
    }
}
