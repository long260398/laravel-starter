<?php

namespace App\Modules\Team\Filament\Resources\TeamMembers\Schemas;

use App\Enums\PublishStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Modules\Team\Models\TeamMember;
use Closure;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, callable $set, callable $get): void {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->label('Đường dẫn (slug)')
                    ->required()
                    ->maxLength(255)
                    ->rules([self::uniqueSlugRule()]),
                TextInput::make('title')
                    ->label('Chức danh')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Vd: Kỹ thuật viên chính'),
                TextInput::make('department')
                    ->label('Nhóm / bộ phận')
                    ->maxLength(255)
                    ->datalist(fn (): array => TeamMember::departmentSuggestions())
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : null)
                    ->helperText('Vd: Bác sĩ, Lễ tân. Để trống nếu không phân nhóm.'),
                Textarea::make('short_bio')
                    ->label('Giới thiệu ngắn')
                    ->maxLength(300)
                    ->rows(3)
                    ->columnSpanFull(),
                RichEditor::make('content')
                    ->label('Nội dung chi tiết')
                    ->fileAttachmentsDisk(config('media.disk'))
                    ->fileAttachmentsDirectory('content')
                    ->columnSpanFull(),
                MediaPicker::make('photo')
                    ->label('Ảnh')
                    ->image()
                    ->disk(config('media.disk'))
                    ->directory('team')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->helperText('Chỉ đăng ảnh khi nhân viên đã đồng ý.'),
                TextInput::make('years_experience')
                    ->label('Số năm kinh nghiệm')
                    ->numeric()
                    ->minValue(0),
                TagsInput::make('specialties')
                    ->label('Chuyên môn')
                    ->placeholder('Nhập rồi Enter để thêm'),
                Toggle::make('is_featured')
                    ->label('Thành viên nổi bật'),
                Select::make('status')
                    ->label('Trạng thái')
                    ->options(PublishStatus::class)
                    ->required()
                    ->native(false),
            ]);
    }

    /**
     * Không dùng `->unique(ignoreRecord: true)` mặc định của Filament vì nó
     * không phân biệt được "slug đang nằm trong thùng rác" (bản ghi đã xoá
     * mềm, vẫn chiếm unique index) với "slug đang được dùng" — 2 trường hợp
     * cần 2 thông báo khác nhau cho Admin/Editor.
     */
    private static function uniqueSlugRule(): Closure
    {
        return fn (?TeamMember $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $conflict = TeamMember::withTrashed()
                ->where('slug', $value)
                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->first();

            if ($conflict === null) {
                return;
            }

            if ($conflict->trashed()) {
                $fail('Slug này đang nằm trong thùng rác — khôi phục hoặc đổi slug.');

                return;
            }

            $fail('Slug này đã được sử dụng.');
        };
    }
}
