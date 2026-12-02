<?php

namespace Tests\Unit;

use App\Modules\Team\Models\TeamMember;
use Tests\TestCase;

class TeamMemberInitialTest extends TestCase
{
    public function test_multi_word_name_uses_the_first_letter_of_the_last_word(): void
    {
        $this->assertSame('L', TeamMember::initialOf('Nguyễn Thị Lan'));
        $this->assertSame('A', TeamMember::initialOf('Trần Văn An'));
    }

    public function test_single_word_name_uses_its_first_letter(): void
    {
        $this->assertSame('M', TeamMember::initialOf('Mai'));
    }

    public function test_accented_letters_are_preserved_and_uppercased(): void
    {
        $this->assertSame('Á', TeamMember::initialOf('Nguyễn Ánh'));
        $this->assertSame('Á', TeamMember::initialOf('nguyễn ánh'));
    }

    public function test_extra_surrounding_and_inner_whitespace_is_ignored(): void
    {
        $this->assertSame('L', TeamMember::initialOf('  Nguyễn   Thị   Lan  '));
    }

    public function test_avatar_tone_is_stable_for_the_same_name(): void
    {
        $tone = TeamMember::avatarToneOf('Nguyễn Thị Lan');

        $this->assertSame($tone, TeamMember::avatarToneOf('Nguyễn Thị Lan'));
        $this->assertContains($tone, ['a', 'b']);
    }

    public function test_avatar_tone_covers_both_values_across_different_names(): void
    {
        $tones = collect(['Nguyễn Thị Lan', 'Trần Minh Anh', 'Phạm Thu Hương', 'Lê Văn Khoa', 'Vũ Ngọc Mai', 'Đỗ Gia Hân'])
            ->map(fn (string $name) => TeamMember::avatarToneOf($name))
            ->unique();

        $this->assertCount(2, $tones, 'Kỳ vọng cả 2 tông "a" và "b" đều xuất hiện trong bộ tên demo.');
    }
}
