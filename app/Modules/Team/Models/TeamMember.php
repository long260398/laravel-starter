<?php

namespace App\Modules\Team\Models;

use App\Contracts\HasMediaUsageLabel;
use App\Enums\PublishStatus;
use App\Models\Concerns\TracksContentMediaUsage;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media;
use App\Modules\Team\Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'title', 'department', 'short_bio', 'content', 'photo',
    'years_experience', 'specialties', 'is_featured', 'status', 'sort_order',
])]
class TeamMember extends Model implements HasMediaUsageLabel
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory, SoftDeletes, TracksContentMediaUsage, TracksMediaUsage {
        TracksMediaUsage::releaseMediaOnForceDelete as private defaultReleaseMediaOnForceDelete;
    }

    /**
     * @var array<string, string>
     */
    protected array $fileColumns = [];

    protected string $contentMediaColumn = 'content';

    public function __construct(array $attributes = [])
    {
        // STANDARDS.md: code mới không hardcode disk 'public' — $fileColumns
        // không nhận config() làm default property nên phải gán ở đây.
        $this->fileColumns = ['photo' => config('media.disk')];

        parent::__construct($attributes);
    }

    protected static function booted(): void
    {
        static::creating(function (TeamMember $member): void {
            $member->sort_order ??= (static::query()->max('sort_order') ?? 0) + 1;
        });
    }

    /**
     * `content` có thể chứa nhiều ảnh (TracksContentMediaUsage) khác với
     * `photo` (TracksMediaUsage, 1 path cố định) — gỡ đúng loại field.
     */
    public function releaseMediaOnForceDelete(string $field, Media $media): ?string
    {
        if ($field === 'content') {
            $this->removeMediaFromContentField('content', $media);

            return null;
        }

        return $this->defaultReleaseMediaOnForceDelete($field, $media);
    }

    /**
     * Model nằm ngoài App\Models nên HasFactory không tự đoán được tên factory
     * (mặc định Laravel chỉ bỏ tiền tố "App\Models\"), phải override thủ công.
     */
    protected static function newFactory(): TeamMemberFactory
    {
        return TeamMemberFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'is_featured' => 'boolean',
            'years_experience' => 'integer',
            'specialties' => 'array',
        ];
    }

    /**
     * HTML của `content` đã được lọc an toàn — dùng giá trị này khi render ra frontend,
     * không render trực tiếp `content` thô (yêu cầu bắt buộc trong docs/STANDARDS.md).
     */
    protected function safeContent(): Attribute
    {
        return Attribute::get(fn (): string => (string) str((string) $this->content)->sanitizeHtml());
    }

    /**
     * Chữ cái đầu dùng cho avatar khi không có ảnh — xem {@see initialOf()}.
     */
    protected function initial(): Attribute
    {
        return Attribute::get(fn (): string => static::initialOf($this->name));
    }

    /**
     * Tông nền avatar khi không có ảnh — xem {@see avatarToneOf()}.
     */
    protected function avatarTone(): Attribute
    {
        return Attribute::get(fn (): string => static::avatarToneOf($this->name));
    }

    /**
     * Thành viên đã xuất bản. Dùng để lấy thành viên cho frontend.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    /**
     * Thành viên nổi bật (dùng kèm {@see scopePublished()} ở phía gọi).
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Giá trị `department` đã có, đã trim, không rỗng, không trùng — dùng cho
     * datalist gợi ý trên form (chọn lại thay vì gõ mới).
     *
     * @return array<int, string>
     */
    public static function departmentSuggestions(): array
    {
        return static::query()
            ->whereNotNull('department')
            ->pluck('department')
            ->map(fn (string $department): string => trim($department))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Thành viên cho home section: ưu tiên nổi bật; không ai nổi bật thì lấy
     * 6 thành viên published đầu theo sort_order (home section vẫn có nội dung).
     *
     * @return Collection<int, TeamMember>
     */
    public static function homeSectionMembers(): Collection
    {
        $featured = static::query()->published()->featured()->orderBy('sort_order')->take(6)->get();

        return $featured->isNotEmpty()
            ? $featured
            : static::query()->published()->orderBy('sort_order')->take(6)->get();
    }

    /**
     * Chữ cái đầu dùng cho avatar khi thành viên không có ảnh. Tên tiếng Việt
     * nhiều từ lấy chữ đầu của từ CUỐI (vd "Nguyễn Thị Lan" → "L", theo cách
     * gọi tên thân mật tiếng Việt), tên 1 từ lấy chữ đầu của từ đó.
     * `mb_` để giữ đúng chữ có dấu (vd "Ánh" → "Á").
     */
    public static function initialOf(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false || $words === []) {
            return '';
        }

        return mb_strtoupper(mb_substr((string) end($words), 0, 1));
    }

    /**
     * Tông nền avatar — 1 trong 2 tông của theme (`--color-avatar-a`/`-b`,
     * xem docs/THEME-CONTRACT.md mục "Token bắt buộc"), chọn theo hash tên để
     * ổn định qua các lần render (cùng tên luôn ra cùng tông).
     *
     * @return 'a'|'b'
     */
    public static function avatarToneOf(string $name): string
    {
        return crc32($name) % 2 === 0 ? 'a' : 'b';
    }
}
