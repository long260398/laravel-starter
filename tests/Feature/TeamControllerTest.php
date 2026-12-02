<?php

namespace Tests\Feature;

use App\Modules\Team\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_200_and_lists_published_members(): void
    {
        $member = TeamMember::factory()->published()->create();

        $this->get('/team')->assertStatus(200)->assertSee($member->name);
    }

    public function test_index_does_not_list_draft_members(): void
    {
        $member = TeamMember::factory()->create();

        $this->get('/team')->assertDontSee($member->name);
    }

    public function test_index_shows_flat_list_without_heading_when_nobody_has_a_department(): void
    {
        TeamMember::factory()->published()->create(['department' => null, 'sort_order' => 1]);
        TeamMember::factory()->published()->create(['department' => null, 'sort_order' => 2]);

        $this->get('/team')->assertDontSee('<h2', false);
    }

    public function test_index_groups_members_by_department_case_insensitively(): void
    {
        // sort_order nhỏ nhất ('Bác sĩ', hoa đầu) quyết định cách viết của nhãn nhóm chung.
        TeamMember::factory()->published()->create(['department' => 'Bác sĩ', 'sort_order' => 1]);
        TeamMember::factory()->published()->create(['department' => 'bác sĩ', 'sort_order' => 2]);

        $html = $this->get('/team')->getContent();

        $this->assertSame(1, substr_count($html, '<h2'));
        $this->assertStringContainsString('Bác sĩ', $html);
    }

    public function test_index_group_order_follows_the_smallest_sort_order_in_the_group(): void
    {
        $first = TeamMember::factory()->published()->create(['department' => 'Lễ tân', 'sort_order' => 10]);
        $second = TeamMember::factory()->published()->create(['department' => 'Bác sĩ', 'sort_order' => 1]);

        $html = $this->get('/team')->getContent();

        $this->assertTrue(strpos($html, 'Bác sĩ') < strpos($html, 'Lễ tân'));
    }

    public function test_show_returns_200_for_published_member(): void
    {
        $member = TeamMember::factory()->published()->create();

        $this->get("/team/{$member->slug}")->assertStatus(200)->assertSee($member->name);
    }

    public function test_show_returns_404_for_draft_member(): void
    {
        $member = TeamMember::factory()->create();

        $this->get("/team/{$member->slug}")->assertStatus(404);
    }

    public function test_show_returns_404_for_unknown_slug(): void
    {
        $this->get('/team/khong-ton-tai')->assertStatus(404);
    }

    public function test_team_route_is_not_shadowed_by_static_page_fallback(): void
    {
        $member = TeamMember::factory()->published()->create();

        $this->get('/team')->assertSee($member->name);
    }
}
