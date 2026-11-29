<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Rarity;

use App\Application\Services\TimezoneServiceInterface;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Achievements\Application\Services\AchievementGranterInterface;
use Modules\Achievements\Application\Services\AchievementRarityInterface;
use Modules\Achievements\Domain\Enums\GrantSource;
use Modules\Achievements\Domain\ValueObjects\NewGrant;
use Modules\Achievements\Infrastructure\Rarity\NightlyAchievementRarity;
use Modules\Achievements\Jobs\RefreshAchievementRarityJob;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsShowcase;
use Tests\Support\Modules\ModuleTestCase;
use Tests\Support\Time\UsesUtcStorage;

/**
 * Rarity is the share of the people active in the last twelve months who hold an achievement:
 * accounts with a fact in that time, neither deactivated nor anonymized, and only accounts that still
 * exist.
 */
final class AchievementRarityTest extends ModuleTestCase
{
    use BuildsAchievements;
    use BuildsShowcase;
    use UsesUtcStorage;

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useUtcStorage();
        $this->withoutStarterCatalogue();
        $this->travelTo('2026-11-22 10:00:00');
    }

    public function test_the_share_counts_only_active_holders_among_active_people(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;
        $ana = $this->person('Ana');
        $luis = $this->person('Luis');
        $marta = $this->person('Marta');
        $this->factAt($ana, '2026-10-01 18:00:00');
        $this->factAt($luis, '2026-09-01 18:00:00');
        $this->factAt($marta, '2026-08-01 18:00:00');
        $this->factAt($marta, '2026-08-02 18:00:00');
        $this->grantAt($ana, $achievement);
        // Holds it but played nothing in the last twelve months: neither counted nor holding
        $old = $this->person('Pedro');
        $this->factAt($old, '2025-11-21 18:00:00');
        $this->grantAt($old, $achievement);

        $rarity = app(AchievementRarityInterface::class)->refresh();

        $this->assertSame(3, $rarity->activePeople);
        $this->assertEqualsWithDelta(33.33, $rarity->shareOf($achievement), 0.01);
    }

    public function test_twelve_months_back_from_the_display_day_counts(): void
    {
        $person = $this->person('Ana');
        $this->factAt($person, '2025-11-22 00:00:00');

        $this->assertSame(1, app(AchievementRarityInterface::class)->refresh()->activePeople);
    }

    public function test_deactivated_anonymized_and_vanished_accounts_never_count(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;
        $active = $this->person('Ana');
        $this->factAt($active, '2026-10-01 18:00:00');
        $deactivated = $this->person('Luis');
        $this->factAt($deactivated, '2026-10-01 18:00:00');
        $this->grantAt($deactivated, $achievement);
        $deactivated->delete();
        $anonymized = UserModel::factory()->create(['anonymized_at' => now()]);
        $this->factAt($anonymized, '2026-10-01 18:00:00');
        $this->grantAt($anonymized, $achievement);
        // The facts of an account deleted for good stay without a foreign key
        $vanished = '0195f3a2-7c1e-7d4b-9a8e-2f6c1b3d4e99';
        $this->factAt($vanished, '2026-10-01 18:00:00');
        $this->grantAt($vanished, $achievement);

        $rarity = app(AchievementRarityInterface::class)->refresh();

        $this->assertSame(1, $rarity->activePeople);
        $this->assertSame(0.0, $rarity->shareOf($achievement));
    }

    public function test_bots_never_count_among_active_people_nor_hold(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;
        $active = $this->person('Ana');
        $this->factAt($active, '2026-10-01 18:00:00');
        $bot = UserModel::factory()->create();
        $this->factAt($bot, '2026-10-01 18:00:00');
        $this->grantAt($bot, $achievement);
        $this->turnIntoBot($bot);

        $rarity = app(AchievementRarityInterface::class)->refresh();

        $this->assertSame(1, $rarity->activePeople);
        $this->assertSame(0.0, $rarity->shareOf($achievement));
    }

    public function test_with_nobody_active_there_is_no_rarity(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;

        $this->assertNull(app(AchievementRarityInterface::class)->refresh()->shareOf($achievement));
    }

    public function test_it_is_read_from_the_last_photo_and_never_computed_on_reading(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;
        $ana = $this->person('Ana');
        $this->factAt($ana, '2026-10-01 18:00:00');
        $this->grantAt($ana, $achievement);
        $this->assertNull(app(AchievementRarityInterface::class)->current()->takenAt);
        $this->refreshRarity();
        // A holder added behind its back is not seen until the next photo
        $luis = $this->person('Luis');
        $this->factAt($luis, '2026-10-01 18:00:00');
        $this->app->forgetScopedInstances();

        $photo = app(AchievementRarityInterface::class)->current();
        $this->assertSame(100.0, $photo->shareOf($achievement));
        // 03:30 of the display day (Madrid, UTC+1), whenever the job ran
        $this->assertSame('2026-11-22 02:30:00', $photo->takenAt?->format('Y-m-d H:i:s'));

        // Without a photo there is nothing: never what is there now
        DB::table('achievements_snapshots')->delete();
        $this->app->forgetScopedInstances();

        $this->assertNull(app(AchievementRarityInterface::class)->current()->shareOf($achievement));
        $this->assertNull(app(AchievementRarityInterface::class)->current()->takenAt);
    }

    public function test_a_grant_never_changes_it_until_the_next_night(): void
    {
        $achievement = (string) $this->achievement(['version' => 1, 'metric' => 'manual'])->id;
        $ana = $this->person('Ana');
        $this->factAt($ana, '2026-10-01 18:00:00');
        $this->refreshRarity();

        app(AchievementGranterInterface::class)->grant(new NewGrant((string) $ana->id, $achievement, GrantSource::Manual, true));
        $this->app->forgetScopedInstances();

        $this->assertSame(0.0, app(AchievementRarityInterface::class)->current()->shareOf($achievement));

        $this->travel(1)->days();
        $this->refreshRarity();

        $this->assertSame(100.0, app(AchievementRarityInterface::class)->current()->shareOf($achievement));
    }

    public function test_a_revoke_never_changes_it_either(): void
    {
        $achievement = (string) $this->achievement(['version' => 1, 'metric' => 'manual'])->id;
        $ana = $this->person('Ana');
        $this->factAt($ana, '2026-10-01 18:00:00');
        $grant = app(AchievementGranterInterface::class)->grant(new NewGrant((string) $ana->id, $achievement, GrantSource::Manual, true));
        $this->assertNotNull($grant);
        $this->travelTo('2026-11-23 04:00:00');
        $this->refreshRarity();

        app(AchievementGranterInterface::class)->revoke($grant->id, (string) $this->person('Admin')->id, 'Concedido por error');
        $this->app->forgetScopedInstances();

        $this->assertSame(100.0, app(AchievementRarityInterface::class)->current()->shareOf($achievement));
    }

    public function test_before_the_nights_time_the_photo_is_of_the_night_before(): void
    {
        // 02:00 in Madrid: tonight's 03:30 has not come yet
        $this->travelTo('2026-11-22 01:00:00');

        $this->assertSame('2026-11-21 02:30:00', app(AchievementRarityInterface::class)->refresh()->takenAt?->format('Y-m-d H:i:s'));
    }

    public function test_a_grant_in_the_photos_own_second_waits_for_the_next_one(): void
    {
        $achievement = (string) $this->achievement($this->countRule())->id;
        $ana = $this->person('Ana');
        $this->factAt($ana, '2026-10-01 18:00:00');
        $this->grantAt($ana, $achievement, '2026-11-22 02:30:00');

        $this->assertSame(0.0, app(AchievementRarityInterface::class)->refresh()->shareOf($achievement));
    }

    public function test_a_photo_older_than_26_hours_is_warned_once_a_day(): void
    {
        $log = Log::spy();
        // 27 hours before now: last night's photo was never taken
        $this->photoTakenAt('2026-11-21 07:00:00');

        app(AchievementRarityInterface::class)->current();
        $this->app->forgetScopedInstances();
        app(AchievementRarityInterface::class)->current();

        $log->shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context = []): bool => ($context['reason'] ?? null) === 'snapshot_stale' && ($context['hours'] ?? null) === 27,
        );
    }

    public function test_last_nights_photo_is_not_warned(): void
    {
        $log = Log::spy();
        $this->photoTakenAt('2026-11-22 02:30:00');

        app(AchievementRarityInterface::class)->current();

        $log->shouldNotHaveReceived('warning');
    }

    public function test_neither_grants_nor_revokes_queue_a_photo(): void
    {
        Bus::fake([RefreshAchievementRarityJob::class]);
        $achievement = (string) $this->achievement(['version' => 1, 'metric' => 'manual'])->id;
        $grant = app(AchievementGranterInterface::class)->grant(new NewGrant((string) $this->person('Ana')->id, $achievement, GrantSource::Manual, true));
        $this->assertNotNull($grant);

        app(AchievementGranterInterface::class)->revoke($grant->id, (string) $this->person('Admin')->id, 'Concedido por error');

        Bus::assertNotDispatched(RefreshAchievementRarityJob::class);
    }

    public function test_it_is_computed_every_night(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(
            static fn ($event): bool => $event->description === 'achievements:rarity',
        );

        $this->assertCount(1, $events);
        $event = $events->first();
        $this->assertInstanceOf(Event::class, $event);
        $this->assertSame('30 3 * * *', $event->expression);
        $zone = $event->timezone;
        $this->assertSame(app(TimezoneServiceInterface::class)->displayTimezone()->getName(), $zone instanceof DateTimeZone ? $zone->getName() : $zone);
    }

    public function test_an_unreadable_photo_is_no_photo(): void
    {
        DB::table('achievements_snapshots')->insert([
            'key' => NightlyAchievementRarity::KEY,
            'taken_at' => '2026-11-22 03:30:00',
            'data' => '{"shares": "rota"}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $photo = app(AchievementRarityInterface::class)->current();

        $this->assertSame(0, $photo->activePeople);
        $this->assertNull($photo->takenAt);
    }

    private function photoTakenAt(string $takenAt): void
    {
        DB::table('achievements_snapshots')->insert([
            'key' => NightlyAchievementRarity::KEY,
            'taken_at' => $takenAt,
            'data' => '{"activePeople": 1, "shares": {}}',
            'created_at' => $takenAt,
            'updated_at' => $takenAt,
        ]);
    }

    public function test_the_active_people_query_has_an_index_of_its_own(): void
    {
        $indexes = array_column(Schema::getIndexes('achievements_facts'), 'columns', 'name');

        $this->assertSame(['occurred_at', 'user_id'], $indexes['achievements_facts_occurred_at_index'] ?? null);
        $this->assertTrue(DB::table('achievements_facts')->doesntExist());
    }
}
