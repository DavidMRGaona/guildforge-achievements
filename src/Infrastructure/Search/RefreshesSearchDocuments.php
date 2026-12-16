<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Search;

use App\Application\Search\Services\SearchIndexerInterface;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\AchievementModel;

/**
 * Keeps the search documents of achievements in line with the catalogue: saving refreshes the
 * document (the source drops it when the achievement is inactive, secret or not obtainable),
 * deleting forgets it, and a change to the settings refreshes all of them, since which kinds,
 * seasons and secrets are on decides what can be got. The indexer queues the work for after the
 * commit and never throws.
 */
final class RefreshesSearchDocuments
{
    public static function register(): void
    {
        AchievementModel::saved(static function (AchievementModel $achievement): void {
            self::indexer()->refresh(AchievementSearchSource::TYPE, (string) $achievement->id);
        });
        AchievementModel::deleted(static function (AchievementModel $achievement): void {
            self::indexer()->forget(AchievementSearchSource::TYPE, (string) $achievement->id);
        });
    }

    public static function refreshAll(): void
    {
        $indexer = self::indexer();

        foreach (AchievementModel::query()->pluck('id') as $id) {
            $indexer->refresh(AchievementSearchSource::TYPE, (string) $id);
        }
    }

    private static function indexer(): SearchIndexerInterface
    {
        return resolve(SearchIndexerInterface::class);
    }
}
