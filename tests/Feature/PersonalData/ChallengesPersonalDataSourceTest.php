<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Challenges\ChallengeProgress;
use Modules\Achievements\Domain\Entities\Challenge;
use Modules\Achievements\Domain\Repositories\ChallengeRepositoryInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\ChallengeModel;
use Modules\Achievements\Infrastructure\PersonalData\ChallengesPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsChallenges;
use Tests\Support\PersonalData\PersonalDataPerson;
use Tests\Support\PersonalData\PersonalDataSourceTestCase;

final class ChallengesPersonalDataSourceTest extends PersonalDataSourceTestCase
{
    use BuildsAchievements;
    use BuildsChallenges;

    protected ?string $moduleName = 'achievements';

    protected function personalDataSource(): PersonalDataSourceInterface
    {
        return $this->app->make(ChallengesPersonalDataSource::class);
    }

    protected function seedPersonalData(PersonalDataSubject $subject, PersonalDataPerson $person): void
    {
        $userId = (string) $subject->userId();
        $this->counted($this->challenge([], ['audience' => 'members']), [$userId, $this->account()]);
        $managed = $this->challenge([], ['created_by' => $userId]);
        $this->repository()->close($managed->id, $userId, new DateTimeImmutable('2026-12-20 12:00:00'));
    }

    protected function personalDataTables(): array
    {
        return ['achievements_challenge_contributors', 'achievements_challenge_audience', 'achievements_challenge_listed', 'achievements_challenges'];
    }

    public function test_the_copy_tells_ones_own_part_of_each_challenge(): void
    {
        [$ana, $luis] = [$this->account(), $this->account()];
        $this->counted($this->challenge([], ['name' => 'Cuarenta partidas', 'audience' => 'members']), [$ana, $luis]);
        $this->challenge([], ['name' => 'El mío', 'created_by' => $ana]);

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $mine = array_column($export->data['challenges'], null, 'name');
        $this->assertSame([3, true, []], [$mine['Cuarenta partidas']['contribution'], $mine['Cuarenta partidas']['counted_as_member'], $mine['Cuarenta partidas']['roles']]);
        $this->assertSame([null, null, ['created']], [$mine['El mío']['contribution'], $mine['El mío']['counted_as_member'], $mine['El mío']['roles']]);
        $record = array_column($export->records, null, 'title')['Reto "Cuarenta partidas"'];
        $this->assertSame(['3', 'Sí'], [$record->fields['Tu aportación'], $record->fields['Contabas como socio']]);
        $this->assertStringNotContainsString($luis, (string) json_encode([$export->data, $export->records]));
    }

    public function test_erasing_keeps_the_totals_and_does_not_touch_the_date_of_change(): void
    {
        [$ana, $luis] = [$this->account(), $this->account()];
        $challenge = $this->challenge([], ['audience' => 'members', 'created_by' => $ana]);
        $this->counted($challenge, [$ana, $luis]);
        ChallengeModel::query()->toBase()->where('id', $challenge->id)->update(['updated_at' => '2030-01-01 10:00:00']);

        DB::transaction(fn () => $this->personalDataSource()->eraseFor(PersonalDataSubject::forAccount($ana)));

        $challenge->refresh();
        $this->assertSame([6, 2, null], [$challenge->progress, $challenge->contributors, $challenge->created_by]);
        $this->assertSame('2030-01-01 10:00:00', DB::table('achievements_challenges')->where('id', $challenge->id)->value('updated_at'));
        $this->assertSame([$luis], $this->repository()->contributorIds($challenge->id));
        $this->assertSame([$luis], $this->repository()->listed($challenge->id));
    }

    /**
     * @param  list<string>  $people
     */
    private function counted(ChallengeModel $challenge, array $people): void
    {
        $at = new DateTimeImmutable('2026-12-20 12:00:00');
        $this->repository()->rememberAudience($challenge->id, array_fill_keys($people, true), replace: true, at: $at);
        $saved = $this->repository()->saveProgress(
            $challenge->id,
            new ChallengeProgress(3 * count($people), array_fill_keys($people, 3), array_fill_keys($people, $at), null),
            $at,
            (int) $this->repository()->find($challenge->id)?->countVersion,
        );
        $this->assertInstanceOf(Challenge::class, $saved);
        $this->repository()->replaceListed($challenge->id, $people, $at);
    }

    private function repository(): ChallengeRepositoryInterface
    {
        return $this->app->make(ChallengeRepositoryInterface::class);
    }
}
