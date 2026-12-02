<?php

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\User;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Modules\Team\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Modules\Team\Models\TeamMember;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TeamMemberResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_team_members(): void
    {
        $response = $this->get('/admin/team-members');

        $response->assertRedirect('/admin/login');
    }

    public function test_can_list_team_members(): void
    {
        $this->actingAs(User::factory()->create());

        $members = TeamMember::factory()->count(3)->create();

        Livewire::test(ListTeamMembers::class)
            ->assertOk()
            ->assertCanSeeTableRecords($members);
    }

    public function test_can_create_team_member_with_slug_generated_from_name(): void
    {
        Storage::fake(config('media.disk'));

        $this->actingAs(User::factory()->create());

        Livewire::test(CreateTeamMember::class)
            ->fillForm([
                'name' => 'Nguyễn Thị Lan',
                'title' => 'Kỹ thuật viên chính',
                'status' => PublishStatus::Draft,
                'photo' => UploadedFile::fake()->image('lan.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $member = TeamMember::query()->where('name', 'Nguyễn Thị Lan')->first();

        $this->assertNotNull($member);
        $this->assertSame(Str::slug('Nguyễn Thị Lan'), $member->slug);
        $this->assertTrue(Storage::disk(config('media.disk'))->exists($member->photo));
    }

    public function test_can_update_team_member(): void
    {
        $this->actingAs(User::factory()->create());

        $member = TeamMember::factory()->create();

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->fillForm([
                'name' => 'Tên đã sửa',
                'slug' => 'ten-da-sua',
                'years_experience' => 5,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('team_members', [
            'id' => $member->id,
            'name' => 'Tên đã sửa',
            'slug' => 'ten-da-sua',
            'years_experience' => 5,
        ]);
    }

    public function test_cannot_reuse_slug_of_a_live_team_member(): void
    {
        $this->actingAs(User::factory()->create());

        TeamMember::factory()->create(['slug' => 'da-ton-tai']);
        $member = TeamMember::factory()->create();

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->fillForm(['slug' => 'da-ton-tai'])
            ->call('save')
            ->assertHasFormErrors(['slug']);
    }

    public function test_cannot_reuse_slug_of_a_trashed_team_member_and_message_says_so(): void
    {
        $this->actingAs(User::factory()->create());

        $trashed = TeamMember::factory()->create(['slug' => 'trong-thung-rac']);
        $trashed->delete();

        Livewire::test(CreateTeamMember::class)
            ->fillForm([
                'name' => 'Người mới',
                'slug' => 'trong-thung-rac',
                'title' => 'Chức danh',
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_can_soft_delete_restore_and_force_delete_team_member(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $member = TeamMember::factory()->create();

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertSoftDeleted('team_members', ['id' => $member->id]);

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->callAction(RestoreAction::class);

        $this->assertDatabaseHas('team_members', ['id' => $member->id, 'deleted_at' => null]);

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->callAction(DeleteAction::class);

        Livewire::test(EditTeamMember::class, ['record' => $member->getRouteKey()])
            ->callAction(ForceDeleteAction::class);

        $this->assertDatabaseMissing('team_members', ['id' => $member->id]);
    }

    public function test_team_members_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create());

        $first = TeamMember::factory()->create();
        $second = TeamMember::factory()->create();
        $third = TeamMember::factory()->create();

        Livewire::test(ListTeamMembers::class)
            ->call('reorderTable', [$third->getKey(), $second->getKey(), $first->getKey()]);

        $this->assertTrue(
            $third->refresh()->sort_order < $second->refresh()->sort_order
            && $second->sort_order < $first->refresh()->sort_order,
        );
    }

    public function test_editor_has_full_crud_but_cannot_force_delete_team_member(): void
    {
        $editor = User::factory()->editor()->create();
        $member = TeamMember::factory()->create();

        $this->assertTrue($editor->can('viewAny', TeamMember::class));
        $this->assertTrue($editor->can('update', $member));
        $this->assertTrue($editor->can('delete', $member));
        $this->assertFalse($editor->can('forceDelete', $member));
    }

    public function test_admin_can_force_delete_team_member(): void
    {
        $admin = User::factory()->admin()->create();
        $member = TeamMember::factory()->create();

        $this->assertTrue($admin->can('forceDelete', $member));
    }

    public function test_department_datalist_suggests_existing_trimmed_values(): void
    {
        TeamMember::factory()->create(['department' => ' Bác sĩ ']);
        TeamMember::factory()->create(['department' => 'Lễ tân']);
        TeamMember::factory()->create(['department' => null]);

        $this->assertSame(['Bác sĩ', 'Lễ tân'], TeamMember::departmentSuggestions());
    }

    public function test_department_is_trimmed_when_saved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateTeamMember::class)
            ->fillForm([
                'name' => 'Người mới',
                'title' => 'Chức danh',
                'department' => '  Lễ tân  ',
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('team_members', ['name' => 'Người mới', 'department' => 'Lễ tân']);
    }

    public function test_safe_content_strips_unsafe_html(): void
    {
        $member = TeamMember::factory()->make([
            'content' => '<p>Nội dung hợp lệ</p><script>alert("xss")</script>',
        ]);

        $this->assertStringContainsString('<p>Nội dung hợp lệ</p>', $member->safe_content);
        $this->assertStringNotContainsString('<script>', $member->safe_content);
    }
}
