<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\SendAdminInvite;
use App\Filament\Resources\Users\UserResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private bool $inviteFailed = false;

    /**
     * Không đặt mật khẩu hộ (STANDARDS.md) — lưu 1 chuỗi ngẫu nhiên không ai
     * biết, không bao giờ dùng được để đăng nhập; user chỉ đăng nhập được sau
     * khi tự đặt mật khẩu qua link mời gửi ở {@see afterCreate()}.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Hash::make(Str::random(64));

        return $data;
    }

    protected function afterCreate(): void
    {
        try {
            app(SendAdminInvite::class)->handle($this->record);
        } catch (Throwable) {
            $this->inviteFailed = true;

            Notification::make()
                ->title('Chưa gửi được email')
                ->body('Tài khoản đã được tạo, nhưng gửi email mời thất bại — kiểm tra cấu hình mail rồi bấm "Gửi lại link mời".')
                ->warning()
                ->send();
        }
    }

    /**
     * Thất bại gửi mail đã tự hiện cảnh báo riêng ở {@see afterCreate()} —
     * không hiện thêm toast "Tạo thành công" mặc định của Filament đè lên.
     */
    protected function getCreatedNotification(): ?Notification
    {
        return $this->inviteFailed ? null : parent::getCreatedNotification();
    }
}
