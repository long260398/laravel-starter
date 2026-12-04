<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\SendAdminInvite;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Throwable;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->resendInviteAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * Gửi lại link mời tự huỷ link cũ (mỗi user chỉ có 1 token mời — xem
     * App\Actions\SendAdminInvite), dùng được cả khi user chưa từng đặt mật
     * khẩu lẫn khi muốn cấp lại link cho user cũ.
     */
    private function resendInviteAction(): Action
    {
        return Action::make('resendInvite')
            ->label('Gửi lại link mời')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->action(function (): void {
                try {
                    app(SendAdminInvite::class)->handle($this->record);

                    Notification::make()
                        ->title('Đã gửi lại link mời')
                        ->success()
                        ->send();
                } catch (Throwable) {
                    Notification::make()
                        ->title('Chưa gửi được email')
                        ->body('Kiểm tra cấu hình mail rồi thử lại.')
                        ->warning()
                        ->send();
                }
            });
    }
}
