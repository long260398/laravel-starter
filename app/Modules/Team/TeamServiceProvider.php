<?php

namespace App\Modules\Team;

use App\Modules\Team\Database\Seeders\TeamDemoSeeder;
use App\Modules\Team\Models\TeamMember;
use App\Modules\Team\Policies\TeamMemberPolicy;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Chỉ được đăng ký (bởi App\Providers\ModulesServiceProvider) khi
 * config('modules.team.enabled') = true — không cần tự kiểm tra lại cờ
 * này ở đây, vì provider này không tồn tại trong request khi module tắt.
 */
class TeamServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'team');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        Gate::policy(TeamMember::class, TeamMemberPolicy::class);

        $registry = $this->app->make(ModuleRegistry::class);

        $registry->registerNavItem('team::nav-item');

        $registry->registerDemoSeeder(TeamDemoSeeder::class);

        $registry->registerHomeSection('team::home-section', fn (): array => [
            'members' => TeamMember::homeSectionMembers(),
        ]);

        $registry->registerSitemapUrls(fn () => TeamMember::query()->published()->get()->map(
            fn (TeamMember $member): array => [
                'loc' => route('team.show', $member->slug),
                'lastmod' => $member->updated_at,
            ],
        ));

        $registry->registerThemeViewContract(function (): array {
            $member = TeamMember::factory()->published()->create();

            return [
                'team/index.blade.php' => ['team::index', [
                    'groups' => collect([['label' => null, 'members' => collect([$member])]]),
                ]],
                'team/show.blade.php' => ['team::show', ['member' => $member]],
                'team/nav-item.blade.php' => ['team::nav-item', []],
                'team/home-section.blade.php' => ['team::home-section', ['members' => collect([$member])]],
                'team/components/team-member-card.blade.php' => ['team::components.team-member-card', ['member' => $member]],
            ];
        });
    }
}
