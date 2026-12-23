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
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Modules\Achievements\Domain\Enums\GrantLogAction;
use Modules\Achievements\Domain\Enums\GrantSource;
use Modules\Achievements\Domain\Repositories\AchievementGrantRepositoryInterface;
use Modules\Achievements\Domain\Rules\ShownToOthersRule;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\AchievementGrantLogModel;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\AchievementGrantModel;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\AchievementModel;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Repositories\EloquentPendingAchievementNoticeRepository;

/**
 * The achievements somebody holds, their history with the reasons the team wrote about them, and,
 * for the team, what they granted or took away (never to whom, nor what they wrote about others).
 *
 * «Mentor» is told by its month alone and never by its place among the rest: it falls a fixed time
 * after somebody's first game, so its day would point at who was new. The ids of grants and entries
 * carry the instant they were written and are never handed over.
 *
 * Erasing keeps the history without the account and its reasons. What the person did as part of the
 * team keeps their id, which names nobody once the core has anonymized the account.
 */
final readonly class GrantsPersonalDataSource implements PersonalDataSourceInterface
{
    public function __construct(
        private AchievementGrantRepositoryInterface $grants,
        private ExportedMoments $moments,
    ) {}

    public function key(): string
    {
        return 'achievements.grants';
    }

    public function label(): string
    {
        return __('achievements::personal_data.grants.label');
    }

    public function describe(): array
    {
        return array_map(static fn (string $category): PersonalDataCategoryDTO => new PersonalDataCategoryDTO(
            __('achievements::personal_data.grants.categories.'.$category),
            __('achievements::personal_data.grants.categories.'.$category.'_purpose'),
            PersonalDataLegalBasis::LegitimateInterests,
        ), ['held', 'history', 'team']);
    }

    public function exportFor(PersonalDataSubject $subject): PersonalDataExportDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataExportDTO::nothing();
        }

        $data = ['achievements' => $this->held($userId), 'history' => $this->history($userId), 'done_for_others' => $this->doneForOthers($userId)];
        $records = array_merge(
            array_map($this->heldRecord(...), $data['achievements']),
            array_map($this->historyRecord(...), $data['history']),
            array_map($this->teamRecord(...), $data['done_for_others']),
        );

        return $records === [] ? PersonalDataExportDTO::nothing() : new PersonalDataExportDTO(
            array_map(static fn (array $rows): array => array_map(static fn (array $row): array => array_diff_key($row, ['when' => true]), $rows), $data),
            $records,
        );
    }

    public function eraseFor(PersonalDataSubject $subject): PersonalDataErasureDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataErasureDTO::erased();
        }

        // The notices waiting for its grants go with them (foreign key)
        $this->grants->deleteForUser($userId);

        return PersonalDataErasureDTO::anonymized();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function held(string $userId): array
    {
        $waiting = DB::table(EloquentPendingAchievementNoticeRepository::TABLE)->where('user_id', $userId)->pluck('grant_id')->flip();
        $rows = [];

        foreach (AchievementGrantModel::query()->with('achievement')->where('user_id', $userId)->get() as $grant) {
            $rows[] = [
                'achievement' => (string) $grant->achievement?->name,
                ...$this->when($grant->granted_at, $grant->achievement),
                'season' => $grant->season,
                'source' => $grant->source,
                'silent' => $grant->silent,
                'notice_waiting' => $waiting->has($grant->id),
            ];
        }

        return $this->inOrder($rows);
    }

    /**
     * What a rule granted and was taken away later is told by its month whatever the achievement
     * counts now: once nobody holds it the team may change what it counts, and only one still held
     * is sure to count the same.
     *
     * @return list<array<string, mixed>>
     */
    private function history(string $userId): array
    {
        $entries = AchievementGrantLogModel::query()->with('achievement')->where('user_id', $userId)->orderBy('created_at')->get();
        $takenAway = [];

        foreach ($entries as $entry) {
            if ($entry->action === GrantLogAction::Revoked->value) {
                $takenAway[$entry->achievement_id.'|'.$entry->season_key] = $entry->created_at;
            }
        }

        $rows = [];

        foreach ($entries as $entry) {
            $last = $takenAway[$entry->achievement_id.'|'.$entry->season_key] ?? null;
            $byMonth = $entry->source === GrantSource::Rule->value && $last !== null && $last >= $entry->created_at;
            $rows[] = [
                'achievement' => $entry->achievement_name,
                'action' => $entry->action,
                ...$this->when($entry->created_at, $byMonth ? null : $entry->achievement),
                'season' => $entry->season_key === '' ? null : $entry->season_key,
                'source' => $entry->source,
                'reason' => $entry->reason,
            ];
        }

        return $this->inOrder($rows);
    }

    /**
     * What the person granted or took away: when, never to whom nor the reason, written about them.
     *
     * @return list<array<string, mixed>>
     */
    private function doneForOthers(string $userId): array
    {
        $rows = [];

        foreach (AchievementGrantLogModel::query()->where('actor_id', $userId)->get() as $entry) {
            $rows[] = [
                'achievement' => $entry->achievement_name,
                'action' => $entry->action,
                'at' => $this->moments->iso($entry->created_at),
                'when' => $this->moments->text($entry->created_at),
                'season' => $entry->season_key === '' ? null : $entry->season_key,
                'source' => $entry->source,
            ];
        }

        return $this->inOrder($rows);
    }

    /**
     * The instant, or only the month: for an achievement others see by closed months, and without
     * one (it no longer exists), since nothing says any more whether it was one of them.
     *
     * @return array{at: string|null, month: string, when: string}|array{at: string|null, when: string}
     */
    private function when(DateTimeInterface $instant, ?AchievementModel $achievement): array
    {
        if (! $achievement instanceof AchievementModel || ShownToOthersRule::byClosedMonths($achievement->getRawOriginal('rule'))) {
            return ['at' => null, 'month' => $this->moments->month($instant), 'when' => $this->moments->monthText($instant)];
        }

        return ['at' => $this->moments->iso($instant), 'when' => $this->moments->text($instant)];
    }

    /**
     * By what is told of when, then by name: the place of one told by its month says nothing more. At
     * the same instant a grant goes before taking it away.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function inOrder(array $rows): array
    {
        $key = static fn (array $row): string => implode("\0", [$row['month'] ?? $row['at'], $row['achievement'], $row['season'] ?? '', $row['action'] ?? '']);
        usort($rows, static fn (array $a, array $b): int => $key($a) <=> $key($b));

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function heldRecord(array $row): PersonalDataRecordDTO
    {
        return new PersonalDataRecordDTO(__('achievements::personal_data.grants.records.held', ['name' => $row['achievement']]), [
            $this->field('granted') => (string) $row['when'],
            ...$this->common($row),
            $this->field('notice') => __('achievements::personal_data.grants.notice.'.match (true) {
                $row['notice_waiting'] => 'waiting',
                $row['silent'] => 'silent',
                default => 'told',
            }),
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function historyRecord(array $row): PersonalDataRecordDTO
    {
        return new PersonalDataRecordDTO(
            __('achievements::personal_data.grants.records.history_'.$this->action($row), ['name' => $row['achievement']]),
            [
                $this->field('when') => (string) $row['when'],
                ...$this->common($row),
                ...($row['reason'] === null ? [] : [$this->field('reason') => (string) $row['reason']]),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function teamRecord(array $row): PersonalDataRecordDTO
    {
        return new PersonalDataRecordDTO(
            __('achievements::personal_data.grants.records.team_'.$this->action($row), ['name' => $row['achievement']]),
            [$this->field('when') => (string) $row['when'], ...$this->common($row)],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private function common(array $row): array
    {
        return [
            $this->field('source') => ExportedLabels::source((string) $row['source']),
            ...($row['season'] === null ? [] : [$this->field('season') => (string) $row['season']]),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function action(array $row): string
    {
        return $row['action'] === GrantLogAction::Revoked->value ? 'revoked' : 'granted';
    }

    private function field(string $name): string
    {
        return __('achievements::personal_data.grants.fields.'.$name);
    }
}
