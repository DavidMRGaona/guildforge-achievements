<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Domain\ValueObjects\AchievementPreferences;
use Modules\Achievements\Infrastructure\PersonalData\PreferencesPersonalDataSource;
use Modules\Achievements\Tests\Support\BuildsAchievements;
use Tests\Support\PersonalData\PersonalDataPerson;
use Tests\Support\PersonalData\PersonalDataSourceTestCase;

final class PreferencesPersonalDataSourceTest extends PersonalDataSourceTestCase
{
    use BuildsAchievements;

    protected ?string $moduleName = 'achievements';

    protected function personalDataSource(): PersonalDataSourceInterface
    {
        return $this->app->make(PreferencesPersonalDataSource::class);
    }

    protected function seedPersonalData(PersonalDataSubject $subject, PersonalDataPerson $person): void
    {
        $this->preferences()->save(new AchievementPreferences((string) $subject->userId(), hidden: true));
    }

    protected function personalDataTables(): array
    {
        return ['achievements_preferences'];
    }

    public function test_the_copy_tells_the_choices_with_the_names_of_the_featured(): void
    {
        $ana = $this->account();
        $achievement = $this->achievement($this->countRule(), ['name' => 'Diez partidas']);
        $gone = '0195f3a2-7c1e-7d4b-9a8e-000000000000';
        $this->preferences()->save(new AchievementPreferences($ana, featured: [$gone, $achievement->id], announceRare: true, inLeaderboard: false));

        $export = $this->personalDataSource()->exportFor(PersonalDataSubject::forAccount($ana));

        $this->assertSame([false, ['Diez partidas'], true, false], array_slice(array_values($export->data['preferences']), 0, 4));
        $this->assertSame(['No', 'Diez partidas', 'Sí', 'No'], array_slice(array_values($export->records[0]->fields), 0, 4));
    }

    private function preferences(): AchievementPreferencesRepositoryInterface
    {
        return $this->app->make(AchievementPreferencesRepositoryInterface::class);
    }
}
