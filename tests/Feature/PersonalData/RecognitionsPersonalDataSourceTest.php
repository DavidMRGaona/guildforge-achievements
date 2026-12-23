<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Recognitions\Recognition;
use Modules\Achievements\Domain\Repositories\RecognitionRepositoryInterface;
use Modules\Achievements\Infrastructure\PersonalData\RecognitionsPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Modules\Achievements\Tests\Support\BuildsRecognitions;
use Tests\Support\PersonalData\PersonalDataPerson;
use Tests\Support\PersonalData\PersonalDataSourceTestCase;

final class RecognitionsPersonalDataSourceTest extends PersonalDataSourceTestCase
{
    use BuildsAchievements;
    use BuildsRecognitions;

    private const string SESSIONS = 'game-tables.session';

    protected ?string $moduleName = 'achievements';

    protected function personalDataSource(): PersonalDataSourceInterface
    {
        return $this->app->make(RecognitionsPersonalDataSource::class);
    }

    protected function seedPersonalData(PersonalDataSubject $subject, PersonalDataPerson $person): void
    {
        $userId = (string) $subject->userId();
        $other = $this->account();
        $this->recognise($userId, $other);
        $this->recognise($other, $userId);
        $this->repository()->markPrompted($userId, [[self::SESSIONS, 'mesa-1']], new DateTimeImmutable('2026-12-09 10:00:00'));
    }

    protected function personalDataTables(): array
    {
        return ['achievements_recognitions', 'achievements_recognition_prompts'];
    }

    public function test_the_copy_never_tells_who_gave_one_nor_the_day_or_the_game(): void
    {
        [$ana, $bob] = [$this->account(), $this->account()];
        $this->recognise($bob, $ana, 'mesa-77', '2026-12-08 21:43:00');

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $this->assertSame([['type' => 'Gran ambiente', 'month' => '2026-12']], $export->data['received']);
        $this->assertSame('Has recibido "Gran ambiente"', $export->records[0]->title);
        $this->assertSame(['Mes' => 'diciembre de 2026'], $export->records[0]->fields);
        $everything = (string) json_encode([$export->data, $export->records]);
        foreach ([$bob, 'mesa-77', '43:00', '2026-12-0', (string) DB::table('achievements_recognitions')->value('id')] as $hint) {
            $this->assertStringNotContainsString($hint, $everything);
        }
    }

    public function test_the_copy_tells_what_one_gave_and_never_to_whom(): void
    {
        [$ana, $bob] = [$this->account(), $this->account()];
        $this->recognise($ana, $bob);

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $this->assertSame(['Gran ambiente', 'game_session'], [$export->data['given'][0]['type'], $export->data['given'][0]['kind']]);
        $this->assertSame('Partida', $export->records[0]->fields['Por']);
        $this->assertStringNotContainsString($bob, (string) json_encode([$export->data, $export->records]));
    }

    private function recognise(string $giver, string $receiver, string $subject = 'mesa-1', string $at = '2026-12-08 20:00:00'): void
    {
        $given = $this->repository()->give($this->typeId(), $giver, $receiver, self::SESSIONS, $subject, 'game_session', new DateTimeImmutable($at));
        $this->assertInstanceOf(Recognition::class, $given);
    }

    private function repository(): RecognitionRepositoryInterface
    {
        return $this->app->make(RecognitionRepositoryInterface::class);
    }
}
