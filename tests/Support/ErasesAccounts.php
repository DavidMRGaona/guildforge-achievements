<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Support;

use App\Application\PersonalData\Services\PersonalDataReaderInterface;
use App\Domain\PersonalData\ValueObjects\PersonalDataSubject;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * An account's data erased as the core does it when it anonymizes one: every source, in one
 * transaction.
 */
trait ErasesAccounts
{
    protected function eraseAccount(UserModel|string $user): void
    {
        $id = strtolower($user instanceof UserModel ? (string) $user->id : $user);

        $this->assertTrue($this->app->make(PersonalDataReaderInterface::class)->eraseFor(PersonalDataSubject::forAccount($id))->isRead());
    }
}
