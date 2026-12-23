<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\Services\UserServiceInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Application\Services\AchievementGranterInterface;
use Modules\Achievements\Domain\Challenges\ChallengeProgress;
use Modules\Achievements\Domain\Enums\GrantSource;
use Modules\Achievements\Domain\Recognitions\RecognitionRefusal;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Domain\Repositories\ChallengeRepositoryInterface;
use Modules\Achievements\Domain\Repositories\MentorDecisionRepositoryInterface;
use Modules\Achievements\Domain\Repositories\RecognitionRepositoryInterface;
use Modules\Achievements\Domain\ValueObjects\AchievementPreferences;
use Modules\Achievements\Domain\ValueObjects\MentorDecision;
use Modules\Achievements\Domain\ValueObjects\NewGrant;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsActivityFacts;
use Modules\Achievements\Tests\Support\BuildsChallenges;
use Modules\Achievements\Tests\Support\BuildsRecognitions;
use Tests\Support\Modules\ModuleTestCase;

/**
 * Whatever was already on its way (a page left open, a queued job, a count made of facts read before)
 * writes nothing about an account anonymized meanwhile. Every place of the module that writes an
 * account's id has its line here, but creating a challenge from the panel (ChallengeResourceTest).
 */
final class ErasedDataStaysErasedTest extends ModuleTestCase
{
    use BuildsAchievements;
    use BuildsActivityFacts;
    use BuildsChallenges;
    use BuildsRecognitions;

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    private string $gone;

    private string $luis;

    private DateTimeImmutable $at;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gone = $this->account();
        $this->luis = $this->account();
        $this->at = new DateTimeImmutable('2026-12-20 12:00:00');
        $this->app->make(UserServiceInterface::class)->anonymize($this->gone);
    }

    public function test_choices_saved_from_a_page_left_open(): void
    {
        $preferences = $this->app->make(AchievementPreferencesRepositoryInterface::class);

        $preferences->save(new AchievementPreferences($this->gone, hidden: true));
        $preferences->saveShowcase($this->gone, true, []);
        $preferences->saveChoices($this->gone, announceRare: true, inLeaderboard: null);
        $preferences->saveChoices($this->luis, announceRare: true, inLeaderboard: null);

        $this->assertSame([$this->luis], DB::table('achievements_preferences')->pluck('user_id')->all());
    }

    public function test_recognitions_and_the_invitations_to_give_them(): void
    {
        $recognitions = $this->app->make(RecognitionRepositoryInterface::class);

        $recognitions->markPrompted($this->gone, [['game-tables.session', 'mesa-1']], $this->at);
        $this->assertSame(RecognitionRefusal::AccountGone, $recognitions->give($this->typeId(), $this->luis, $this->gone, 'game-tables.session', 'mesa-1', 'game_session', $this->at));
        $this->assertSame(RecognitionRefusal::AccountGone, $recognitions->give($this->typeId(), $this->gone, $this->luis, 'game-tables.session', 'mesa-1', 'game_session', $this->at));

        $this->assertSame([0, 0], [DB::table('achievements_recognition_prompts')->count(), $this->recognitionCount()]);
    }

    public function test_facts_grants_and_mentor_decisions(): void
    {
        $this->ledgerSubject('game-tables.session', 's1', 'game_session', [$this->recordedFact($this->gone, 'director'), $this->recordedFact($this->luis)]);
        $grant = $this->app->make(AchievementGranterInterface::class)->grant(new NewGrant($this->gone, $this->achievement($this->countRule())->id, GrantSource::Rule, silent: false));
        $this->app->make(MentorDecisionRepositoryInterface::class)->record([
            new MentorDecision($this->gone, $this->luis, $this->at),
            new MentorDecision($this->luis, $this->gone, $this->at),
        ]);

        $this->assertNull($grant);
        $this->assertSame([$this->luis], DB::table('achievements_facts')->pluck('user_id')->all());
        $this->assertSame([$this->luis => null], DB::table('achievements_mentor_decisions')->pluck('mentor_id', 'newcomer_id')->all());
        $this->assertSame(0, DB::table('achievements_grant_log')->where('user_id', $this->gone)->count());
    }

    public function test_the_count_the_audience_and_the_list_of_a_challenge(): void
    {
        $challenge = $this->challenge([], ['audience' => 'members']);
        $people = [$this->gone => 3, $this->luis => 3];

        $this->repository()->rememberAudience($challenge->id, array_fill_keys(array_keys($people), true), replace: true, at: $this->at);
        $this->repository()->saveProgress($challenge->id, new ChallengeProgress(6, $people, array_fill_keys(array_keys($people), $this->at), null), $this->at, (int) $this->repository()->find($challenge->id)?->countVersion);
        $this->repository()->replaceListed($challenge->id, array_map(strval(...), array_keys($people)), $this->at);

        foreach (['achievements_challenge_audience', 'achievements_challenge_contributors', 'achievements_challenge_listed'] as $table) {
            $this->assertSame([$this->luis], DB::table($table)->pluck('user_id')->all(), $table);
        }
    }

    public function test_who_closes_a_challenge(): void
    {
        $challenge = $this->challenge();
        $this->repository()->close($challenge->id, $this->gone, $this->at);
        $this->assertNotNull($challenge->refresh()->closed_at);
        $this->assertNull($challenge->closed_by);
    }

    private function repository(): ChallengeRepositoryInterface
    {
        return $this->app->make(ChallengeRepositoryInterface::class);
    }
}
