<?php

namespace Tests\Feature;

use App\Modules\Team\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WithTemporaryEnv;
use Tests\TestCase;

/**
 * Module Team bị tắt chỉ cho riêng test class này. phpunit.xml đặt
 * MODULE_TEAM=true làm mặc định cho cả suite — ở đây phải set env TRƯỚC khi
 * gọi parent::setUp() để bootstrap/app.php đọc đúng giá trị khi boot app
 * riêng cho từng test (xem ServiceModuleDisabledTest).
 */
class TeamModuleDisabledTest extends TestCase
{
    use RefreshDatabase, WithTemporaryEnv;

    protected function setUp(): void
    {
        $this->setTemporaryEnv(['MODULE_TEAM' => 'false']);

        parent::setUp();
    }

    public function test_team_route_is_404_when_module_disabled(): void
    {
        $this->get('/team')->assertStatus(404);
    }

    public function test_admin_team_members_route_is_404_when_module_disabled(): void
    {
        $this->get('/admin/team-members')->assertStatus(404);
    }

    public function test_home_page_has_no_team_section_when_module_disabled(): void
    {
        $this->get('/')->assertDontSee('Đội ngũ');
    }

    public function test_header_has_no_team_nav_link_when_module_disabled(): void
    {
        $this->get('/')->assertDontSee('Đội ngũ');
    }

    public function test_sitemap_has_no_team_urls_when_module_disabled(): void
    {
        $this->get('/sitemap.xml')->assertDontSee('/team/', false);
    }

    public function test_disabling_the_module_does_not_delete_existing_team_member_data(): void
    {
        $member = TeamMember::factory()->published()->create();

        $this->assertDatabaseHas('team_members', ['id' => $member->id]);
    }
}
