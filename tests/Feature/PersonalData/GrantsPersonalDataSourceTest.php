<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Application\Services\AchievementGranterInterface;
use Modules\Achievements\Domain\Entities\AchievementGrant;
use Modules\Achievements\Domain\Enums\GrantSource;
use Modules\Achievements\Domain\Repositories\PendingAchievementNoticeRepositoryInterface;
use Modules\Achievements\Domain\ValueObjects\NewGrant;
use Modules\Achievements\Infrastructure\PersonalData\GrantsPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Tests\Support\PersonalData\PersonalDataPerson;
use Tests\Support\PersonalData\PersonalDataSourceTestCase;

final class GrantsPersonalDataSourceTest extends PersonalDataSourceTestCase
{
    use BuildsAchievements;

    private const array MANUAL = ['version' => 1, 'metric' => 'manual'];

    protected ?string $moduleName = 'achievements';

    protected function personalDataSource(): PersonalDataSourceInterface
    {
        return $this->app->make(GrantsPersonalDataSource::class);
    }

    protected function seedPersonalData(PersonalDataSubject $subject, PersonalDataPerson $person): void
    {
        $userId = (string) $subject->userId();
        $actor = $this->account();
        $kept = $this->grant($userId, $this->achievement(self::MANUAL)->id, $actor, "Lo pidió {$person->name()}, {$person->email}, {$person->phone}");
        $this->app->make(PendingAchievementNoticeRepositoryInterface::class)->add($kept->id);
        $lost = $this->grant($userId, $this->achievement(self::MANUAL)->id, $actor, null);
        $this->granter()->revoke($lost->id, $actor, "{$person->firstName} ya no viene");
    }

    protected function personalDataTables(): array
    {
        return ['achievements_grants', 'achievements_grant_log', 'achievements_pending_notices'];
    }

    public function test_the_copy_tells_the_achievements_their_history_and_the_reasons(): void
    {
        [$ana, $actor] = [$this->account(), $this->account()];
        $this->travelTo('2026-11-15 18:00:00');
        $this->grant($ana, $this->achievement(self::MANUAL, ['name' => 'Fundadora'])->id, $actor, 'Estuvo en la primera reunión');
        $lost = $this->grant($ana, $this->achievement(self::MANUAL, ['name' => 'Efímero'])->id, $actor, null);
        $this->granter()->revoke($lost->id, $actor, 'Fue un error');

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $this->assertSame(['Fundadora'], array_column($export->data['achievements'], 'achievement'));
        $this->assertSame([['Efímero', 'granted', null], ['Efímero', 'revoked', 'Fue un error'], ['Fundadora', 'granted', 'Estuvo en la primera reunión']], array_map(
            static fn (array $entry): array => [$entry['achievement'], $entry['action'], $entry['reason']],
            $export->data['history'],
        ));
        $this->assertSame(['Logro "Fundadora"', 'Historial: se te concedió "Efímero"', 'Historial: se te retiró "Efímero"', 'Historial: se te concedió "Fundadora"'], array_column($export->records, 'title'));
        $this->assertSame('Fue un error', $export->records[2]->fields['Motivo']);
        $this->assertSame('A mano', $export->records[0]->fields['Origen']);
        // Never who in the team did it
        $this->assertStringNotContainsString($actor, (string) json_encode([$export->data, $export->records]));
    }

    public function test_the_team_reads_what_they_did_and_never_to_whom_nor_why(): void
    {
        [$ana, $actor] = [$this->account(), $this->account()];
        $grant = $this->grant($ana, $this->achievement(self::MANUAL, ['name' => 'Fundadora'])->id, $actor, 'Ana ayudó mucho');
        $this->granter()->revoke($grant->id, $actor, 'Ana lo pidió');

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($actor));

        $this->assertSame([], $export->data['achievements']);
        $this->assertSame([], $export->data['history']);
        $this->assertEqualsCanonicalizing(['granted', 'revoked'], array_column($export->data['done_for_others'], 'action'));
        $everything = (string) json_encode([$export->data, $export->records], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($ana, $everything);
        $this->assertStringNotContainsString('Ana', $everything);
    }

    public function test_mentor_is_told_by_its_month_and_never_by_its_place_or_an_id(): void
    {
        $ana = $this->account();
        $mentor = $this->achievement(['version' => 1, 'metric' => 'mentor', 'threshold' => 1], ['name' => 'Mentor']);
        // Between two others, so its place would tell its day
        $ids = [];
        foreach ([['2026-11-03 10:00:00', 'Antes'], ['2026-11-19 03:00:00', null], ['2026-11-28 10:00:00', 'Después']] as [$when, $name]) {
            $this->travelTo($when);
            $id = $name === null ? $mentor->id : $this->achievement(self::MANUAL, ['name' => $name])->id;
            $ids[] = $this->granter()->grant(new NewGrant($ana, $id, GrantSource::Rule, silent: false))?->id;
        }

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        foreach (['achievements', 'history'] as $list) {
            $this->assertSame(['Mentor', 'Antes', 'Después'], array_column($export->data[$list], 'achievement'));
            $this->assertSame(['2026-11', null], [$export->data[$list][0]['month'], $export->data[$list][0]['at']]);
            $this->assertNotNull($export->data[$list][1]['at']);
        }
        $this->assertSame('noviembre de 2026', $export->records[0]->fields['Conseguido']);
        $everything = (string) json_encode([$export->data, $export->records]);
        $this->assertStringNotContainsString('2026-11-19', $everything);
        $this->assertStringNotContainsString('19\/11\/2026', $everything);
        foreach (array_filter($ids) as $id) {
            $this->assertStringNotContainsString($id, $everything);
        }
    }

    public function test_an_achievement_that_no_longer_exists_is_told_by_its_month(): void
    {
        [$ana, $actor] = [$this->account(), $this->account()];
        $achievement = $this->achievement(['version' => 1, 'metric' => 'mentor', 'threshold' => 1], ['name' => 'Mentor']);
        $grant = $this->grant($ana, $achievement->id, $actor, null);
        $this->granter()->revoke($grant->id, $actor, 'Se retira');
        $achievement->delete();

        $history = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana))->data['history'];

        $this->assertSame([null, null], array_column($history, 'at'));
    }

    public function test_a_rule_that_changed_never_uncovers_when_it_granted_what_was_taken_away(): void
    {
        [$ana, $actor] = [$this->account(), $this->account()];
        $achievement = $this->achievement(['version' => 1, 'metric' => 'mentor', 'threshold' => 1], ['name' => 'Bienvenida']);
        $kept = $this->achievement($this->countRule(), ['name' => 'Diez partidas']);
        $this->travelTo('2026-11-19 03:00:00');
        $grant = $this->granter()->grant(new NewGrant($ana, $achievement->id, GrantSource::Rule, silent: false));
        $this->granter()->grant(new NewGrant($ana, $kept->id, GrantSource::Rule, silent: false));
        $this->travelTo('2026-11-25 10:00:00');
        $this->granter()->revoke((string) $grant?->id, $actor, 'Se retira');
        // Nobody holds it now, so the team may make it count something else, and give it back by hand
        $achievement->update(['rule' => $this->countRule()]);
        $this->travelTo('2026-11-28 10:00:00');
        $this->grant($ana, $achievement->id, $actor, null);

        $history = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana))->data['history'];

        $told = array_map(static fn (array $entry): array => [$entry['achievement'], $entry['action'], $entry['source'], $entry['at'] === null], $history);
        $this->assertEqualsCanonicalizing([
            ['Bienvenida', 'granted', 'rule', true],
            ['Bienvenida', 'revoked', 'manual', false],
            ['Bienvenida', 'granted', 'manual', false],
            // Still held: its rule cannot have changed what it measures
            ['Diez partidas', 'granted', 'rule', false],
        ], $told);
        $this->assertStringNotContainsString('2026-11-19', (string) json_encode(array_filter($history, static fn (array $entry): bool => $entry['achievement'] === 'Bienvenida')));
    }

    public function test_erasing_keeps_the_history_without_the_person_and_what_they_did_for_others(): void
    {
        [$ana, $luis, $actor] = [$this->account(), $this->account(), $this->account()];
        $achievement = $this->achievement(self::MANUAL);
        $this->grant($ana, $achievement->id, $actor, 'Por Ana');
        $this->grant($luis, $achievement->id, $ana, 'Ayudó');

        DB::transaction(fn () => $this->personalDataSource()->eraseFor(PersonalDataSubject::forAccount($ana)));

        $forgotten = DB::table('achievements_grant_log')->whereNull('user_id')->sole();
        $this->assertNull($forgotten->reason);
        $this->assertSame($achievement->name, $forgotten->achievement_name);
        $this->assertSame([$luis], DB::table('achievements_grants')->pluck('user_id')->all());
        $this->assertSame([$luis, 'Ayudó'], [DB::table('achievements_grant_log')->where('actor_id', $ana)->value('user_id'), DB::table('achievements_grant_log')->where('actor_id', $ana)->value('reason')]);
    }

    private function grant(string $userId, string $achievementId, string $actorId, ?string $reason): AchievementGrant
    {
        $grant = $this->granter()->grant(new NewGrant($userId, $achievementId, GrantSource::Manual, silent: true, actorId: $actorId, reason: $reason));
        $this->assertInstanceOf(AchievementGrant::class, $grant);

        return $grant;
    }

    private function granter(): AchievementGranterInterface
    {
        return $this->app->make(AchievementGranterInterface::class);
    }
}
