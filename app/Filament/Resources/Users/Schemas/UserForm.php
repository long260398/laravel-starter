<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255)
                    ->helperText(fn (string $operation): ?string => $operation === 'create'
                        ? 'Hệ thống sẽ gửi email đặt mật khẩu tới địa chỉ này — không cần nhập mật khẩu ở đây.'
                        : null),
                Select::make('role')
                    ->label('Vai trò')
                    ->options(UserRole::class)
                    ->required()
                    ->native(false)
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                    ->helperText(fn (?User $record): ?string => $record?->is(auth()->user())
                        ? 'Không thể tự đổi vai trò của chính mình.'
                        : null),
                Toggle::make('is_active')
                    ->label('Đang hoạt động')
                    ->default(true)
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                    ->helperText(fn (?User $record): ?string => $record?->is(auth()->user())
                        ? 'Không thể tự khoá tài khoản của chính mình.'
                        : 'Khoá tài khoản sẽ chặn đăng nhập ngay từ lượt truy cập tiếp theo.'),
            ]);
    }
}
