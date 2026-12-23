<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\Analytics;

use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Testing\TestResponse;
use Modules\Achievements\AchievementsServiceProvider;
use Modules\Achievements\Application\Enums\GiveRecognitionOutcome;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Jobs\EvaluateAchievementsJob;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsActivityFacts;
use Modules\Achievements\Tests\Support\BuildsRecognitions;
use Modules\Achievements\Tests\Support\BuildsShowcase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Activity\InMemoryActivitySource;
use Tests\Support\Analytics\FakeUsagePublisher;
use Tests\Support\Analytics\InteractsWithUsageEvents;
use Tests\Support\Modules\ModuleTestCase;
use Tests\Support\Time\UsesUtcStorage;

/**
 * Usage events (core#943, achievements#67): only what really changed, recorded once the choice is
 * saved, and never which achievements or who holds them.
 */
final class AchievementsUsageEventsTest extends ModuleTestCase
{
    use BuildsAchievements;
    use BuildsActivityFacts;
    use BuildsRecognitions;
    use BuildsShowcase;
    use InteractsWithUsageEvents;
    use UsesUtcStorage;

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    private UserModel $ana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useUtcStorage();
        $this->withoutStarterCatalogue();
        $this->ana = $this->person('Ana');
    }

    public function test_the_declarations_are_valid(): void
    {
        $this->assertUsageEventsAreValid(new AchievementsServiceProvider($this->app));
    }

    public function test_hiding_the_achievements_records_the_choice_once(): void
    {
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => true, 'featured' => []]);

        $usage->assertRecorded('achievements.visibility.changed', ['hidden' => true]);
        $usage->assertNothingUndeclared();
        $this->assertSame(1, $this->recordedCount($usage));

        $this->putProfile(['hidden' => false, 'featured' => []]);

        $usage->assertRecorded('achievements.visibility.changed', ['hidden' => false]);
        $usage->assertNothingUndeclared();
    }

    public function test_saving_the_same_visibility_records_nothing(): void
    {
        $this->choose($this->ana, hidden: true);
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => true, 'featured' => []]);

        $usage->assertNothingRecorded();

        // A person without a row has chosen nothing: visible is the default, so it is no change
        $other = $this->person('Berta');
        $this->actingAs($other)->put('/logros/miembros/'.$this->handleOf($other), ['hidden' => false, 'featured' => []])->assertStatus(303);

        $usage->assertNothingRecorded();
        $usage->assertNothingUndeclared();
    }

    public function test_featuring_records_how_many_and_never_which(): void
    {
        $first = $this->heldBy($this->ana);
        $second = $this->heldBy($this->ana);
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => false, 'featured' => [$first, $second]]);

        $usage->assertRecorded('achievements.featured.changed', ['featured_bucket' => '2-5']);
        $usage->assertNothingUndeclared();
        $this->assertSame(1, $this->recordedCount($usage));
    }

    public function test_the_same_featured_set_in_another_order_or_unchanged_records_nothing(): void
    {
        $first = $this->heldBy($this->ana);
        $second = $this->heldBy($this->ana);
        $this->choose($this->ana, featured: [$first, $second]);
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => false, 'featured' => [$second, $first]]);
        $this->putProfile(['hidden' => false, 'featured' => [$first, $second]]);

        $usage->assertNothingRecorded();
    }

    public function test_clearing_the_featured_ones_records_the_empty_bucket(): void
    {
        $first = $this->heldBy($this->ana);
        $this->choose($this->ana, featured: [$first]);
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => false, 'featured' => []]);

        $usage->assertRecorded('achievements.featured.changed', ['featured_bucket' => '0']);
    }

    public function test_the_leaderboard_choice_from_the_profile_records_only_when_it_changes(): void
    {
        $usage = $this->fakeUsageEvents();

        $this->putProfile(['hidden' => false, 'featured' => [], 'leaderboard' => true]);
        $usage->assertNothingRecorded();

        $this->putProfile(['hidden' => false, 'featured' => [], 'leaderboard' => false]);
        $usage->assertRecorded('achievements.leaderboard.changed', ['shown' => false]);
        $this->assertSame(1, $this->recordedCount($usage));

        $this->putProfile(['hidden' => false, 'featured' => []]);
        $this->assertSame(1, $this->recordedCount($usage));
        $usage->assertNothingUndeclared();
    }

    public function test_a_refused_profile_save_records_nothing(): void
    {
        $notHeld = (string) $this->achievement($this->countRule())->id;
        $usage = $this->fakeUsageEvents();

        $this->actingAs($this->ana)
            ->put('/logros/miembros/'.$this->handleOf($this->ana), ['hidden' => true, 'featured' => [$notHeld]])
            ->assertSessionHasErrors('featured');

        $usage->assertNothingRecorded();
    }

    public function test_the_account_tab_records_the_leaderboard_choice_only_when_it_changes(): void
    {
        $usage = $this->fakeUsageEvents();

        $this->actingAs($this->ana)->put('/logros/preferencias', ['inLeaderboard' => false])->assertStatus(303);

        $usage->assertRecorded('achievements.leaderboard.changed', ['shown' => false]);
        $this->assertSame(1, $this->recordedCount($usage));

        $this->actingAs($this->ana)->put('/logros/preferencias', ['inLeaderboard' => false])->assertStatus(303);
        $this->actingAs($this->ana)->put('/logros/preferencias', [])->assertStatus(303);

        $this->assertSame(1, $this->recordedCount($usage));

        $this->actingAs($this->ana)->put('/logros/preferencias', ['inLeaderboard' => true])->assertStatus(303);

        $usage->assertRecorded('achievements.leaderboard.changed', ['shown' => true]);
        $this->assertSame(2, $this->recordedCount($usage));
        $usage->assertNothingUndeclared();
        $this->assertTrue(app(AchievementPreferencesRepositoryInterface::class)->find((string) $this->ana->id)->inLeaderboard);
    }

    public function test_an_announcement_choice_alone_records_nothing(): void
    {
        $usage = $this->fakeUsageEvents();

        $this->actingAs($this->ana)->put('/logros/preferencias', ['announceRare' => true])->assertStatus(303);

        $usage->assertNothingRecorded();
    }

    public function test_a_recognition_given_is_recorded_without_properties(): void
    {
        $bob = $this->recognitionScene();
        $usage = $this->fakeUsageEvents();

        $this->postRecognition($this->ana, $bob)->assertRedirect()->assertSessionHas('success');

        $usage->assertRecorded('achievements.recognition.given', []);
        $usage->assertNothingUndeclared();
        $this->assertSame(1, $this->recordedCount($usage));
    }

    public function test_a_duplicate_or_refused_recognition_records_nothing(): void
    {
        $bob = $this->recognitionScene();
        $this->assertSame(GiveRecognitionOutcome::Given, $this->recognitions()->give($this->ana, InMemoryActivitySource::TYPE, 'mesa-1', $this->handleOf($bob), $this->typeId()));
        $usage = $this->fakeUsageEvents();

        // The same one again
        $this->postRecognition($this->ana, $bob)->assertSessionHas('info');
        // To oneself
        $this->postRecognition($this->ana, $this->ana)->assertSessionHas('error');

        $usage->assertNothingRecorded();
    }

    private function recordedCount(FakeUsagePublisher $usage): int
    {
        return count($usage->recorded());
    }

    private function heldBy(UserModel $user): string
    {
        $id = strtolower((string) $this->achievement($this->countRule())->id);
        $this->grantAt($user, $id);

        return $id;
    }

    private function recognitionScene(): UserModel
    {
        // The day after the game: later on, the days to recognize somebody run out
        $this->travelTo('2026-12-09 12:00:00');
        $this->registerInMemorySource();
        Bus::fake([EvaluateAchievementsJob::class]);
        $this->switchRecognitions();
        $bob = $this->person('Bob');
        $this->played('mesa-1', '2026-12-08 18:00:00', $this->ana, $bob);

        return $bob;
    }

    /**
     * @return TestResponse<Response>
     */
    private function postRecognition(UserModel $giver, UserModel $receiver): TestResponse
    {
        return $this->actingAs($giver)->post(route('achievements.recognitions.store'), [
            'sourceType' => InMemoryActivitySource::TYPE,
            'subjectId' => 'mesa-1',
            'receiver' => $this->handleOf($receiver),
            'type' => $this->typeId(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function putProfile(array $data): void
    {
        $this->actingAs($this->ana)->put('/logros/miembros/'.$this->handleOf($this->ana), $data)->assertStatus(303);
    }
}
