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
use Modules\Achievements\Domain\Recognitions\Recognition;
use Modules\Achievements\Domain\Recognitions\RecognitionType;
use Modules\Achievements\Domain\Repositories\RecognitionRepositoryInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Repositories\EloquentRecognitionRepository;
use Modules\Achievements\Infrastructure\Recognitions\RecognitionNotices;

/**
 * Recognitions given and received, and what the person was asked about.
 *
 * One received is told by its type and month, as its page does: the day would point at the game. Who
 * gave it, and who got one given, are somebody else's data. Erasing either person deletes it, with the
 * notice it left (#11).
 */
final readonly class RecognitionsPersonalDataSource implements PersonalDataSourceInterface
{
    public function __construct(
        private RecognitionRepositoryInterface $recognitions,
        private RecognitionNotices $notices,
        private ExportedMoments $moments,
    ) {}

    public function key(): string
    {
        return 'achievements.recognitions';
    }

    public function label(): string
    {
        return __('achievements::personal_data.recognitions.label');
    }

    public function describe(): array
    {
        return array_map(static fn (string $category): PersonalDataCategoryDTO => new PersonalDataCategoryDTO(
            __('achievements::personal_data.recognitions.categories.'.$category),
            __('achievements::personal_data.recognitions.categories.'.$category.'_purpose'),
            PersonalDataLegalBasis::LegitimateInterests,
        ), ['recognitions', 'prompts']);
    }

    public function exportFor(PersonalDataSubject $subject): PersonalDataExportDTO
    {
        $userId = $subject->userId();

        if ($userId === null) {
            return PersonalDataExportDTO::nothing();
        }

        $types = $this->recognitions->types();
        $data = ['received' => [], 'given' => [], 'invitations' => []];
        $records = [];

        $received = $this->recognitions->receivedBy($userId);
        // By month and type: not even their order says which came first
        usort($received, fn (Recognition $a, Recognition $b): int => [$this->moments->month($a->givenAt), $this->type($types, $a)] <=> [$this->moments->month($b->givenAt), $this->type($types, $b)]);

        foreach ($received as $recognition) {
            $data['received'][] = ['type' => $this->type($types, $recognition), 'month' => $this->moments->month($recognition->givenAt)];
            $records[] = new PersonalDataRecordDTO($this->record('received', $this->type($types, $recognition)), [
                $this->field('month') => $this->moments->monthText($recognition->givenAt),
            ]);
        }

        foreach (array_reverse($this->recognitions->givenBy($userId)) as $recognition) {
            $data['given'][] = [
                'type' => $this->type($types, $recognition),
                'kind' => $recognition->kind,
                'given_at' => $this->moments->iso($recognition->givenAt),
            ];
            $records[] = new PersonalDataRecordDTO($this->record('given', $this->type($types, $recognition)), [
                $this->field('when') => $this->moments->text($recognition->givenAt),
                $this->field('kind') => ExportedLabels::kind($recognition->kind),
            ]);
        }

        $prompts = DB::table(EloquentRecognitionRepository::PROMPTS_TABLE)
            ->where('user_id', $userId)
            ->orderBy('prompted_at')->orderBy('source_type')->orderBy('subject_id')
            ->get(['source_type', 'subject_id', 'prompted_at']);

        foreach ($prompts as $prompt) {
            $at = Carbon::parse($prompt->prompted_at);
            $data['invitations'][] = ['source' => $prompt->source_type, 'source_id' => $prompt->subject_id, 'invited_at' => $this->moments->iso($at)];
            $records[] = new PersonalDataRecordDTO(__('achievements::personal_data.recognitions.records.invitation'), [
                $this->field('when') => $this->moments->text($at),
            ]);
        }

        return $records === [] ? PersonalDataExportDTO::nothing() : new PersonalDataExportDTO($data, $records);
    }

    public function eraseFor(PersonalDataSubject $subject): PersonalDataErasureDTO
    {
        if ($subject->userId() !== null) {
            // Its notices go after the commit; those naming the account, the core deletes in this erasure
            $this->notices->forget($this->recognitions->deleteForUser($subject->userId()));
        }

        return PersonalDataErasureDTO::erased();
    }

    /**
     * @param  array<string, RecognitionType>  $types
     */
    private function type(array $types, Recognition $recognition): string
    {
        // Its foreign key keeps the type
        return $types[$recognition->typeId]->name;
    }

    private function record(string $name, string $type): string
    {
        return __('achievements::personal_data.recognitions.records.'.$name, ['type' => $type]);
    }

    private function field(string $name): string
    {
        return __('achievements::personal_data.recognitions.fields.'.$name);
    }
}
