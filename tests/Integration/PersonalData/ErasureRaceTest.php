<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Integration\PersonalData;

use App\Application\Services\UserServiceInterface;
use Closure;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Challenges\ChallengeProgress;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Domain\Repositories\ChallengeRepositoryInterface;
use Modules\Achievements\Domain\Repositories\RecognitionRepositoryInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\ChallengeModel;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsChallenges;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use Tests\Support\Modules\ModuleTestCase;

/**
 * An anonymization still running when something else writes, on two real connections (PostgreSQL
 * only: SQLite has no row locks). The other one must wait on the account, holding nothing the erasure
 * needs, and once it commits, write nothing about it.
 *
 * The rows are committed, so the second connection sees them: the database is migrated again for
 * whatever test comes next.
 */
// Skipped before anything boots: with no wrapping transaction, booting on SQLite would leave the
// in-memory database marked as migrated for the next test classes
#[RequiresEnvironmentVariable('DB_CONNECTION', 'pgsql')]
final class ErasureRaceTest extends ModuleTestCase
{
    use BuildsAchievements;
    use BuildsChallenges;
    use RefreshDatabase;

    private const string SECOND = 'achievements_race';

    /** @var list<string> */
    protected array $connectionsToTransact = [];

    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    private string $first;

    private string $ana;

    private ChallengeModel $challenge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = (string) config('database.default');
        config(['database.connections.'.self::SECOND => config('database.connections.'.$this->first)]);
        $this->ana = $this->account();
        // Ana made it, so her erasure writes on its row too
        $this->challenge = $this->challenge([], ['audience' => 'members', 'created_by' => $this->ana]);
        $this->repository()->rememberAudience($this->challenge->id, [$this->ana => true], replace: true, at: $this->at());
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->first);

        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        DB::purge(self::SECOND);
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function writes(): iterable
    {
        yield 'the choices of a page left open' => ['writeChoices', 'achievements_preferences', 'user_id'];
        yield 'an invitation to recognise somebody' => ['writePrompt', 'achievements_recognition_prompts', 'user_id'];
        yield 'the count of a challenge' => ['writeCount', 'achievements_challenge_contributors', 'user_id'];
        yield 'who is a member for a challenge' => ['writeAudience', 'achievements_challenge_audience', 'user_id'];
        yield 'the list of who completed a challenge' => ['writeListed', 'achievements_challenge_listed', 'user_id'];
        yield 'closing a challenge' => ['writeClose', 'achievements_challenges', 'closed_by'];
    }

    #[DataProvider('writes')]
    public function test_it_waits_on_the_account_and_then_writes_nothing_about_it(string $write, string $table, string $column): void
    {
        $this->startAnonymizing();

        $this->assertWaitsOnTheAccount(fn () => $this->{$write}());
        DB::commit();
        $this->onSecond(fn () => $this->{$write}());

        $this->assertSame(0, DB::table($table)->where($column, $this->ana)->count());
    }

    public function test_rewards_take_the_accounts_before_the_challenge(): void
    {
        $this->startAnonymizing();

        $ran = false;
        $this->assertWaitsOnTheAccount(function () use (&$ran): bool {
            return $this->repository()->whileOpen($this->challenge->id, [$this->ana], static function () use (&$ran): void {
                $ran = true;
            });
        });

        $this->assertFalse($ran);
    }

    /**
     * Deleting a challenge takes its row and then, by its foreign keys, everybody's rows of it. Whoever
     * writes those rows takes the challenge before them too, whether the account made it or not.
     */
    public function test_the_rows_of_a_challenge_are_never_taken_before_the_challenge(): void
    {
        $luis = $this->account();
        $challenge = $this->challenge([], ['audience' => 'members']);
        $this->repository()->rememberAudience($challenge->id, [$this->ana => true, $luis => true], replace: true, at: $this->at());
        $this->repository()->replaceListed($challenge->id, [$this->ana, $luis], $this->at());
        // Somebody is deleting it
        $deleting = DB::connection(self::SECOND);
        $deleting->beginTransaction();
        $deleting->table('achievements_challenges')->where('id', $challenge->id)->lockForUpdate()->first();
        DB::statement("SET lock_timeout = '300ms'");

        foreach ([
            fn (): int => $this->repository()->forgetUser($this->ana),
            fn () => $this->repository()->rememberAudience($challenge->id, [$luis => true], replace: true, at: $this->at()),
            fn () => $this->repository()->replaceListed($challenge->id, [$luis], $this->at()),
        ] as $write) {
            $this->assertWaitsOn('achievements_challenges', 'for update', $write);
        }

        $deleting->rollBack();
        DB::statement('SET lock_timeout = 0');
        $this->repository()->forgetUser($this->ana);
        $this->assertSame([$luis], $this->repository()->listed($challenge->id));
    }

    private function writeChoices(): void
    {
        $this->app->make(AchievementPreferencesRepositoryInterface::class)->saveShowcase($this->ana, true, []);
    }

    private function writePrompt(): void
    {
        $this->app->make(RecognitionRepositoryInterface::class)->markPrompted($this->ana, [['game-tables.session', 'mesa-1']], $this->at());
    }

    private function writeCount(): void
    {
        $this->repository()->saveProgress($this->challenge->id, new ChallengeProgress(1, [$this->ana => 1], [$this->ana => $this->at()], null), $this->at(), $this->challenge->refresh()->count_version);
    }

    private function writeAudience(): void
    {
        $this->repository()->rememberAudience($this->challenge->id, [$this->ana => true], replace: true, at: $this->at());
    }

    private function writeListed(): void
    {
        $this->repository()->replaceListed($this->challenge->id, [$this->ana], $this->at());
    }

    private function writeClose(): void
    {
        $this->repository()->close($this->challenge->id, $this->ana, $this->at());
    }

    private function at(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-20 12:00:00');
    }

    /** Built on each connection: the repository keeps the one it was given */
    private function repository(): ChallengeRepositoryInterface
    {
        return $this->app->make(ChallengeRepositoryInterface::class);
    }

    /** The whole anonymization, left uncommitted: its row locks stay held */
    private function startAnonymizing(): void
    {
        DB::beginTransaction();
        $this->app->make(UserServiceInterface::class)->anonymize($this->ana);
    }

    /**
     * The attempt gives up after a short timeout, which proves it waited, on the query that takes the
     * account: whatever row of the module came first would be one the erasure may be waiting for.
     *
     * @param  Closure(): mixed  $attempt
     */
    private function assertWaitsOnTheAccount(Closure $attempt): void
    {
        $this->assertWaitsOn('users', 'for share', fn (): mixed => $this->onSecond($attempt));
    }

    /**
     * @param  Closure(): mixed  $attempt
     */
    private function assertWaitsOn(string $table, string $lock, Closure $attempt): void
    {
        try {
            $attempt();
        } catch (QueryException $exception) {
            $this->assertSame('55P03', $exception->getCode(), 'Expected a lock timeout');
            $this->assertStringContainsString('from "'.$table.'"', $exception->getSql());
            $this->assertStringContainsString($lock, $exception->getSql());

            return;
        }

        $this->fail('It did not wait');
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function onSecond(Closure $work): mixed
    {
        DB::setDefaultConnection(self::SECOND);

        try {
            DB::statement("SET lock_timeout = '300ms'");

            return $work();
        } finally {
            DB::setDefaultConnection($this->first);
        }
    }
}
