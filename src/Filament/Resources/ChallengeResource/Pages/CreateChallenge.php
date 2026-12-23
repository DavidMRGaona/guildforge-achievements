<?php

declare(strict_types=1);

namespace Modules\Achievements\Filament\Resources\ChallengeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Achievements\Filament\Resources\ChallengeResource;
use Modules\Achievements\Filament\Support\ChallengeForm;
use Modules\Achievements\Infrastructure\Support\LiveAccounts;

/**
 * Creating a challenge counts it at once, on the queue (the model's observer).
 */
final class CreateChallenge extends CreateRecord
{
    protected static string $resource = ChallengeResource::class;

    /** Who creates it is read and kept in one transaction: an account erased meanwhile is not named */
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        ChallengeForm::assertLongEnough($data);
        $actor = auth()->user()?->getAuthIdentifier();

        return ChallengeForm::intoRule($data) + ['created_by' => is_string($actor) && LiveAccounts::has($actor) ? $actor : null];
    }
}
