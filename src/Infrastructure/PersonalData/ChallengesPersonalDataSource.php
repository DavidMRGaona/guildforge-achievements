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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Repositories\ChallengeRepositoryInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\ChallengeModel;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Repositories\EloquentChallengeRepository;
use stdClass;

/**
 * What somebody added to each collective challenge, whether they counted as an association member
 * for it, whether its list may name them, and the challenges they created or closed. The totals are
 * everybody's: they stay as counted until the next count.
 */
final readonly class ChallengesPersonalDataSource implements PersonalDataSourceInterface
{
    public function __construct(
        private ChallengeRepositoryInterface $challenges,
        private ExportedMoments $moments,
    ) {}

    public function key(): string
    {
        return 'achievements.challenges';
    }

    public function label(): string
    {
        return __('achievements::personal_data.challenges.label');
    }

    public function describe(): array
    {
        return array_map(static fn (string $category): PersonalDataCategoryDTO => new PersonalDataCategoryDTO(
            __('achievements::personal_data.challenges.categories.'.$category),
            __('achievements::personal_data.challenges.categories.'.$category.'_purpose'),
            PersonalDataLegalBasis::LegitimateInterests,
        ), ['taking_part', 'managing']);
    }

    public function exportFor(PersonalDataSubject $subject): PersonalDataExportDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataExportDTO::nothing();
        }

        $contributions = $this->rows(EloquentChallengeRepository::CONTRIBUTORS_TABLE, $userId);
        $audience = $this->rows(EloquentChallengeRepository::AUDIENCE_TABLE, $userId);
        $listed = $this->rows(EloquentChallengeRepository::LISTED_TABLE, $userId);

        $challenges = ChallengeModel::query()
            ->where(static fn (Builder $either): Builder => $either
                ->whereKey(array_map(strval(...), array_keys($contributions + $audience + $listed)))
                ->orWhere('created_by', $userId)
                ->orWhere('closed_by', $userId))
            ->orderBy('starts_on')->orderBy('id')
            ->get();

        $data = [];
        $records = [];

        foreach ($challenges as $challenge) {
            $contribution = $contributions[$challenge->id] ?? null;
            $member = isset($audience[$challenge->id]) ? (bool) $audience[$challenge->id]->is_member : null;
            $listedAt = isset($listed[$challenge->id]) ? Carbon::parse($listed[$challenge->id]->listed_at) : null;
            $lastAt = $contribution === null ? null : Carbon::parse($contribution->last_contribution_at);
            $created = $challenge->created_by === $userId;
            $closed = $challenge->closed_by === $userId;

            $data[] = [
                'name' => $challenge->name,
                'contribution' => $contribution === null ? null : (int) $contribution->contribution,
                'last_contribution_at' => $lastAt instanceof Carbon ? $this->moments->iso($lastAt) : null,
                'counted_as_member' => $member,
                'listed_at' => $listedAt instanceof Carbon ? $this->moments->iso($listedAt) : null,
                'created_at' => $created && $challenge->created_at !== null ? $this->moments->iso($challenge->created_at) : null,
                'closed_at' => $closed && $challenge->closed_at !== null ? $this->moments->iso($challenge->closed_at) : null,
                'roles' => array_keys(array_filter(['created' => $created, 'closed' => $closed])),
            ];

            $records[] = new PersonalDataRecordDTO(__('achievements::personal_data.challenges.records.challenge', ['name' => $challenge->name]), array_merge(
                $contribution === null ? [] : [$this->field('contribution') => (string) $contribution->contribution],
                $lastAt instanceof Carbon ? [$this->field('last_contribution') => $this->moments->text($lastAt)] : [],
                $member === null ? [] : [$this->field('member') => $this->yesOrNo($member)],
                $listedAt instanceof Carbon ? [$this->field('listed') => $this->moments->day($listedAt)] : [],
                $created ? [$this->field('created') => $challenge->created_at === null ? $this->yesOrNo(true) : $this->moments->text($challenge->created_at)] : [],
                $closed ? [$this->field('closed') => $challenge->closed_at === null ? $this->yesOrNo(true) : $this->moments->text($challenge->closed_at)] : [],
            ));
        }

        return $records === [] ? PersonalDataExportDTO::nothing() : new PersonalDataExportDTO(['challenges' => $data], $records);
    }

    public function eraseFor(PersonalDataSubject $subject): PersonalDataErasureDTO
    {
        if ($subject->userId() !== null) {
            $this->challenges->forgetUser($subject->userId());
        }

        return PersonalDataErasureDTO::erased();
    }

    /**
     * @return array<string, stdClass> by challenge
     */
    private function rows(string $table, string $userId): array
    {
        /** @var array<string, stdClass> $rows */
        $rows = DB::table($table)->where('user_id', $userId)->get()->keyBy('challenge_id')->all();

        return $rows;
    }

    private function field(string $name): string
    {
        return __('achievements::personal_data.challenges.fields.'.$name);
    }

    private function yesOrNo(bool $value): string
    {
        return __('achievements::personal_data.'.($value ? 'yes' : 'no'));
    }
}
