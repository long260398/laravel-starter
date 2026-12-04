<?php

namespace App\Notifications;

use Filament\Facades\Filament;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * Gửi lúc Admin tạo user mới hoặc bấm "Gửi lại link mời" — KHÔNG implement
 * ShouldQueue (khác với thông báo "Quên mật khẩu" mặc định của Filament,
 * `Filament\Auth\Notifications\ResetPassword`, có `ShouldQueue`): gửi lỗi
 * (SMTP sai, mail server down...) phải ném exception NGAY trong request tạo
 * user để Admin thấy cảnh báo "Chưa gửi được email" ngay lúc đó, không phải
 * âm thầm thất bại trong hàng đợi (xem CreateUser/EditUser).
 */
class AdminInviteNotification extends Notification
{
    public function __construct(
        #[SensitiveParameter]
        private readonly string $token,
    ) {}

    /**
     * Dùng trong test để lấy token thật đã gửi (vd kiểm tra gửi lại link thì
     * token cũ hết hiệu lực) — không dùng trong code nghiệp vụ.
     */
    public function token(): string
    {
        return $this->token;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $siteName = setting('site_name', config('app.name'));
        $url = Filament::getResetPasswordUrl($this->token, $notifiable);

        return (new MailMessage)
            ->subject("Lời mời quản lý website {$siteName}")
            ->greeting("Chào {$notifiable->name},")
            ->line("Bạn được mời làm quản trị website {$siteName}.")
            ->line('Bấm nút dưới đây để đặt mật khẩu và vào trang quản trị.')
            ->action('Đặt mật khẩu', $url)
            ->line('Link này chỉ dùng được 1 lần và hết hiệu lực sau 48 giờ.')
            ->line('Nếu bạn không yêu cầu việc này, có thể bỏ qua email này.');
    }
}
