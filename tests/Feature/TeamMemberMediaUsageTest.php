<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Modules\Team\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Hành vi chung của TracksMediaUsage/TracksContentMediaUsage đã được kiểm kỹ
 * qua PostMediaUsageTest/ContentMediaUsageTest — ở đây chỉ xác nhận TeamMember
 * đấu nối đúng 2 trait đó (fileColumns dùng config('media.disk'), field nào
 * gỡ qua defaultReleaseMediaOnForceDelete, field nào qua removeMediaFromContentField).
 */
class TeamMemberMediaUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_member_with_a_photo_registers_its_usage(): void
    {
        Storage::fake(config('media.disk'));

        $path = UploadedFile::fake()->image('member.jpg')->store('team', config('media.disk'));

        TeamMember::factory()->create(['photo' => $path]);

        $this->assertTrue(Media::query()->where('path', $path)->first()->isUsed());
    }

    public function test_clearing_the_photo_releases_its_usage(): void
    {
        Storage::fake(config('media.disk'));

        $path = UploadedFile::fake()->image('member.jpg')->store('team', config('media.disk'));

        $member = TeamMember::factory()->create(['photo' => $path]);
        $member->update(['photo' => null]);

        $this->assertFalse(Media::query()->where('path', $path)->first()->isUsed());
        Storage::disk(config('media.disk'))->assertExists($path);
    }

    public function test_force_deleting_the_member_releases_photo_usage_but_keeps_the_file(): void
    {
        Storage::fake(config('media.disk'));

        $path = UploadedFile::fake()->image('member.jpg')->store('team', config('media.disk'));

        $member = TeamMember::factory()->create(['photo' => $path]);
        $member->forceDelete();

        $this->assertFalse(Media::query()->where('path', $path)->first()->isUsed());
        Storage::disk(config('media.disk'))->assertExists($path);
    }

    public function test_soft_deleting_the_member_keeps_photo_usage(): void
    {
        Storage::fake(config('media.disk'));

        $path = UploadedFile::fake()->image('member.jpg')->store('team', config('media.disk'));

        $member = TeamMember::factory()->create(['photo' => $path]);
        $member->delete();

        $this->assertTrue(Media::query()->where('path', $path)->first()->isUsed());
    }

    public function test_saving_content_registers_usage_for_embedded_images(): void
    {
        Storage::fake(config('media.disk'));

        $path = UploadedFile::fake()->image('bio.jpg')->store('content', config('media.disk'));
        $imgTag = '<img src="'.Storage::disk(config('media.disk'))->url($path).'">';

        $member = TeamMember::factory()->create(['content' => '<p>'.$imgTag.'</p>']);

        $this->assertTrue(Media::query()->where('path', $path)->first()->isUsed());
        $this->assertDatabaseHas('media_usages', [
            'usable_type' => TeamMember::class,
            'usable_id' => $member->id,
            'field' => 'content',
        ]);
    }
}
