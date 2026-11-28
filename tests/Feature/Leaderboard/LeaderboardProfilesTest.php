<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Leaderboard;

use App\Application\Profiles\Services\VisibleProfilesInterface;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Str;
use Modules\Achievements\Infrastructure\Leaderboard\LeaderboardProfiles;
use Tests\Support\Modules\ModuleTestCase;
use Tests\Support\Profiles\FakeVisibleProfiles;

/**
 * The profiles the leaderboard and the recognitions name (#39): only what the core's
 * VisibleProfilesInterface lets the viewer see, asked in chunks the contract accepts.
 */
final class LeaderboardProfilesTest extends ModuleTestCase
{
    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    public function test_only_the_profiles_the_core_lets_the_viewer_see_come_back_keyed_by_account(): void
    {
        $viewer = UserModel::factory()->create();
        $ana = strtolower((string) Str::uuid7());
        $bob = strtolower((string) Str::uuid7());
        $profiles = new FakeVisibleProfiles(
            [FakeVisibleProfiles::profile($ana, 'ana', 'Ana'), FakeVisibleProfiles::profile($bob, 'bob', 'Bob')],
            static fn ($profile, $who): bool => $profile->handle === 'ana' && $who?->getAuthIdentifier() === $viewer->id,
        );
        $this->app->instance(VisibleProfilesInterface::class, $profiles);

        $visible = $this->app->make(LeaderboardProfiles::class)->visibleTo([$bob, $ana], $viewer);

        $this->assertSame([$ana], array_keys($visible));
        $this->assertSame('Ana', $visible[$ana]->publicName);
        $this->assertSame([], $this->app->make(LeaderboardProfiles::class)->visibleTo([$ana], null));
    }

    public function test_more_accounts_than_the_contract_takes_are_asked_in_chunks(): void
    {
        $ids = array_map(static fn (): string => strtolower((string) Str::uuid7()), range(1, VisibleProfilesInterface::MAX_IDS + 1));
        $profiles = new FakeVisibleProfiles([FakeVisibleProfiles::profile($ids[0], 'ana', 'Ana'), FakeVisibleProfiles::profile($ids[VisibleProfilesInterface::MAX_IDS], 'bob', 'Bob')]);
        $this->app->instance(VisibleProfilesInterface::class, $profiles);

        $visible = $this->app->make(LeaderboardProfiles::class)->visibleTo($ids, null);

        $this->assertSame([$ids[0], $ids[VisibleProfilesInterface::MAX_IDS]], array_keys($visible));
        $this->assertSame([VisibleProfilesInterface::MAX_IDS, 1], array_map(static fn (array $call): int => count($call['userIds']), $profiles->calls));
    }
}
