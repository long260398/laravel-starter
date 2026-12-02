<?php

namespace Tests\Feature;

use App\Modules\Team\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamModuleEnabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_featured_members_section(): void
    {
        $member = TeamMember::factory()->published()->featured()->create();

        $response = $this->get('/');

        $response->assertSee('Đội ngũ');
        $response->assertSee($member->name);
    }

    public function test_home_page_falls_back_to_published_members_when_nobody_is_featured(): void
    {
        $member = TeamMember::factory()->published()->create(); // không featured

        $this->get('/')->assertSee($member->name);
    }

    public function test_header_has_team_nav_link(): void
    {
        $this->get('/')->assertSee('Đội ngũ')->assertSee(route('team.index'), false);
    }

    public function test_sitemap_includes_published_member(): void
    {
        $member = TeamMember::factory()->published()->create();

        $this->get('/sitemap.xml')->assertSee(route('team.show', $member->slug), false);
    }

    public function test_sitemap_excludes_draft_member(): void
    {
        $member = TeamMember::factory()->create();

        $this->get('/sitemap.xml')->assertDontSee(route('team.show', $member->slug), false);
    }
}
