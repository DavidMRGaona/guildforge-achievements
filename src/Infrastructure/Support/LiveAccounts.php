<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Support;

use App\Infrastructure\Persistence\Eloquent\Models\UserModel;

/**
 * Whom something may still be written about. Called inside the transaction that writes, before any
 * row of the module: an erasure holds the account first and then takes the module's rows, so
 * whoever writes takes them in that order too and neither waits for the other for ever.
 */
final class LiveAccounts
{
    private const int CHUNK = 500;

    /**
     * Which of these accounts exist and are not anonymized, deactivated ones included, read with a
     * shared lock and in order of id: an erasure under way is waited for, and one that starts now
     * waits for the write and finds it.
     *
     * @param  list<string>  $userIds
     * @return array<string, true> in lower case
     */
    public static function among(array $userIds): array
    {
        $userIds = array_values(array_unique(array_map(strtolower(...), $userIds)));
        sort($userIds, SORT_STRING);
        $live = [];

        foreach (array_chunk($userIds, self::CHUNK) as $chunk) {
            foreach (UserModel::withTrashed()->whereIn('id', $chunk)->orderBy('id')->sharedLock()->get(['id', 'anonymized_at']) as $user) {
                if ($user->anonymized_at === null) {
                    $live[strtolower((string) $user->id)] = true;
                }
            }
        }

        return $live;
    }

    public static function has(string $userId): bool
    {
        return self::among([$userId]) !== [];
    }
}
