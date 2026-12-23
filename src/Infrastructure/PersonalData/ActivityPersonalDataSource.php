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
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Application\Services\CommunityMetricsInterface;
use Modules\Achievements\Domain\Entities\AchievementFact;
use Modules\Achievements\Domain\Repositories\AchievementFactRepositoryInterface;
use Modules\Achievements\Domain\Repositories\MentorDecisionRepositoryInterface;
use Modules\Achievements\Domain\ValueObjects\FactAttribute;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Repositories\EloquentMentorDecisionRepository;

/**
 * What the person took part in (the ledger achievements are counted from) and the «Mentor»
 * decisions about them.
 *
 * Nobody learns from their copy who was new: whoever welcomed people reads only how many, never when
 * each was decided (a fixed time after that person's first game), and whoever was new reads that their
 * first game was looked at, not who ran it.
 */
final readonly class ActivityPersonalDataSource implements PersonalDataSourceInterface
{
    public function __construct(
        private AchievementFactRepositoryInterface $facts,
        private MentorDecisionRepositoryInterface $decisions,
        private CommunityMetricsInterface $community,
        private ExportedMoments $moments,
    ) {}

    public function key(): string
    {
        return 'achievements.activity';
    }

    public function label(): string
    {
        return __('achievements::personal_data.activity.label');
    }

    public function describe(): array
    {
        return [
            new PersonalDataCategoryDTO(
                __('achievements::personal_data.activity.categories.facts'),
                __('achievements::personal_data.activity.categories.facts_purpose'),
                PersonalDataLegalBasis::LegitimateInterests,
            ),
            new PersonalDataCategoryDTO(
                __('achievements::personal_data.activity.categories.mentor'),
                __('achievements::personal_data.activity.categories.mentor_purpose'),
                PersonalDataLegalBasis::LegitimateInterests,
            ),
        ];
    }

    public function exportFor(PersonalDataSubject $subject): PersonalDataExportDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataExportDTO::nothing();
        }

        $activities = [];
        $records = [];

        foreach ($this->facts->forUser($userId) as $fact) {
            $activities[] = $this->row($fact);
            $records[] = $this->record($fact);
        }

        $welcomed = count($this->decisions->welcomed([$userId])[strtolower($userId)] ?? []);
        $firstGameReviewed = DB::table(EloquentMentorDecisionRepository::TABLE)->where('newcomer_id', strtolower($userId))->exists();

        if ($welcomed > 0) {
            $records[] = new PersonalDataRecordDTO(
                __('achievements::personal_data.activity.records.mentor'),
                [__('achievements::personal_data.activity.fields.welcomed') => (string) $welcomed],
            );
        }

        if ($firstGameReviewed) {
            $records[] = new PersonalDataRecordDTO(
                __('achievements::personal_data.activity.records.first_game'),
                [__('achievements::personal_data.activity.fields.first_game_reviewed') => __('achievements::personal_data.yes')],
            );
        }

        return $records === [] ? PersonalDataExportDTO::nothing() : new PersonalDataExportDTO([
            'activities' => $activities,
            'people_welcomed' => $welcomed,
            'first_game_reviewed' => $firstGameReviewed,
        ], $records);
    }

    public function eraseFor(PersonalDataSubject $subject): PersonalDataErasureDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataErasureDTO::erased();
        }

        // Whoever shared something with them may have counted them: read while the facts say who
        $counted = [$userId, ...$this->facts->userIdsSharingSubjectsWith($userId)];

        DB::transaction(function () use ($userId): void {
            $this->facts->deleteForUser($userId);
            $this->decisions->forgetAccount($userId);
        });

        // The cached progress is outside the database: only once the erasure stands
        DB::afterCommit(fn () => $this->community->forgetProgress($counted));

        return PersonalDataErasureDTO::erased();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(AchievementFact $fact): array
    {
        return [
            'kind' => $fact->kind,
            'role' => $fact->role,
            'occurred_at' => $this->moments->iso($fact->occurredAt),
            'placement' => $fact->placement,
            'details' => array_map(static fn (FactAttribute $attribute): string => $attribute->label, $fact->attributes),
            'source' => $fact->sourceType,
            'source_id' => $fact->subjectId,
        ];
    }

    private function record(AchievementFact $fact): PersonalDataRecordDTO
    {
        $fields = [
            $this->field('when') => $this->moments->text($fact->occurredAt),
            $this->field('role') => ExportedLabels::role($fact->role),
        ];

        if ($fact->attributes !== []) {
            $fields[$this->field('details')] = implode(', ', array_map(static fn (FactAttribute $attribute): string => $attribute->label, $fact->attributes));
        }

        if ($fact->placement !== null) {
            $fields[$this->field('placement')] = (string) $fact->placement;
        }

        return new PersonalDataRecordDTO(ExportedLabels::kind($fact->kind), $fields);
    }

    private function field(string $name): string
    {
        return __('achievements::personal_data.activity.fields.'.$name);
    }
}
