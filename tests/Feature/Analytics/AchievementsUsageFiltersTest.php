<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Analytics;

use Modules\Achievements\Application\DTOs\AchievementsSettings;
use Modules\Achievements\Application\Services\AchievementsSettingsInterface;
use Modules\Achievements\Application\Services\AchievementRarityInterface;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsShowcase;
use Tests\Support\Analytics\UsageFilterTestCase;
use Tests\Support\Time\UsesUtcStorage;

/**
 * The leaderboard's season (core#944): the years the page offers, read without any viewer; all
 * time is sent as «none» by the page.
 */
final class AchievementsUsageFiltersTest extends UsageFilterTestCase
{
    use BuildsAchievements;
    use BuildsShowcase;
    use UsesUtcStorage;

    protected ?string $moduleName = 'achievements';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useUtcStorage();
        $this->withoutStarterCatalogue();
        $this->travelTo('2026-11-22 10:00:00');
    }

    public function test_the_leaderboard_declares_its_season_from_the_seasons_on_offer(): void
    {
        $this->settingsWith(['points' => true, 'leaderboard' => true, 'seasons_and_streaks' => true]);
        $achievement = $this->achievement($this->countRule(), ['points' => 10]);
        $this->grantAt($this->person('Ana'), (string) $achievement->id, '2025-06-01 10:00:00');
        $this->photoTaken();

        $this->assertUsageFilters('Achievements/Leaderboard', ['season' => ['2026', '2025']]);
    }

    public function test_it_declares_no_season_while_seasons_are_off(): void
    {
        $this->settingsWith(['points' => true, 'leaderboard' => true, 'seasons_and_streaks' => false]);
        $this->photoTaken();

        $this->assertUsageFilters('Achievements/Leaderboard', ['season' => []]);
    }

    public function test_other_pages_declare_no_filters(): void
    {
        $this->assertNoUsageFilters('Achievements/Index');
        $this->assertNoUsageFilters('Achievements/Recognitions');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function settingsWith(array $values): void
    {
        app(AchievementsSettingsInterface::class)->save(AchievementsSettings::fromArray($values));
        $this->app->forgetScopedInstances();
    }

    private function photoTaken(): void
    {
        $this->app->forgetScopedInstances();
        app(AchievementRarityInterface::class)->refresh();
        $this->app->forgetScopedInstances();
    }
}
