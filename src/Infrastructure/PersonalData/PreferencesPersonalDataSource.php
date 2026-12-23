<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use App\Application\PersonalData\DTOs\PersonalDataCategoryDTO;
use App\Application\PersonalData\DTOs\PersonalDataErasureDTO;
use App\Application\PersonalData\DTOs\PersonalDataExportDTO;
use App\Application\PersonalData\DTOs\PersonalDataRecordDTO;
use App\Domain\PersonalData\PersonalDataLegalBasis;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\AchievementModel;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Repositories\EloquentAchievementPreferencesRepository;

/**
 * What somebody chose about their own achievements. An account that never chose anything has no row.
 */
final readonly class PreferencesPersonalDataSource implements PersonalDataSourceInterface
{
    public function __construct(
        private AchievementPreferencesRepositoryInterface $preferences,
        private ExportedMoments $moments,
    ) {}

    public function key(): string
    {
        return 'achievements.preferences';
    }

    public function label(): string
    {
        return __('achievements::personal_data.preferences.label');
    }

    public function describe(): array
    {
        return [
            new PersonalDataCategoryDTO(
                __('achievements::personal_data.preferences.categories.choices'),
                __('achievements::personal_data.preferences.categories.choices_purpose'),
                PersonalDataLegalBasis::LegitimateInterests,
            ),
            // Off until the person turns it on
            new PersonalDataCategoryDTO(
                __('achievements::personal_data.preferences.categories.announcing'),
                __('achievements::personal_data.preferences.categories.announcing_purpose'),
                PersonalDataLegalBasis::Consent,
            ),
        ];
    }

    public function exportFor(PersonalDataSubject $subject): PersonalDataExportDTO
    {
        $userId = $subject->userId();
        $row = $userId === null ? null : DB::table(EloquentAchievementPreferencesRepository::TABLE)->where('user_id', $userId)->first(['created_at', 'updated_at']);

        if ($userId === null || $row === null) {
            return PersonalDataExportDTO::nothing();
        }

        $chosen = $this->preferences->find($userId);
        $names = AchievementModel::query()->whereKey($chosen->featured)->pluck('name', 'id');
        $featured = array_values(array_filter(array_map(static fn (string $id): ?string => $names->get($id), $chosen->featured)));
        $savedAt = Carbon::parse($row->updated_at ?? $row->created_at);

        return new PersonalDataExportDTO([
            'preferences' => [
                'hidden' => $chosen->hidden,
                'featured' => $featured,
                'announce_rare' => $chosen->announceRare,
                'in_leaderboard' => $chosen->inLeaderboard,
                'saved_at' => $this->moments->iso($savedAt),
            ],
        ], [new PersonalDataRecordDTO($this->label(), [
            $this->field('hidden') => $this->yesOrNo($chosen->hidden),
            $this->field('featured') => $featured === [] ? __('achievements::personal_data.none') : implode(', ', $featured),
            $this->field('announce_rare') => $this->yesOrNo($chosen->announceRare),
            $this->field('in_leaderboard') => $this->yesOrNo($chosen->inLeaderboard),
            $this->field('saved_at') => $this->moments->text($savedAt),
        ])]);
    }

    public function eraseFor(PersonalDataSubject $subject): PersonalDataErasureDTO
    {
        if ($subject->userId() !== null) {
            $this->preferences->deleteForUser($subject->userId());
        }

        return PersonalDataErasureDTO::erased();
    }

    private function field(string $name): string
    {
        return __('achievements::personal_data.preferences.fields.'.$name);
    }

    private function yesOrNo(bool $value): string
    {
        return __('achievements::personal_data.'.($value ? 'yes' : 'no'));
    }
}
