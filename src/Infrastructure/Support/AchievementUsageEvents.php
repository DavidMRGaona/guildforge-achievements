<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Support;

use App\Application\Analytics\DTOs\UsageEventDefinitionDTO;
use App\Application\Analytics\DTOs\UsagePropertyDTO;

/**
 * The module's usage events (core#943). Only closed choices, buckets and yes/no: never an
 * achievement, a person or who holds what, and grants are never recorded.
 */
final class AchievementUsageEvents
{
    /**
     * @return list<UsageEventDefinitionDTO>
     */
    public static function definitions(): array
    {
        return [
            new UsageEventDefinitionDTO('achievements.visibility.changed', 'Visibilidad de logros', [
                'hidden' => UsagePropertyDTO::boolean(),
            ]),
            new UsageEventDefinitionDTO('achievements.leaderboard.changed', 'Clasificación elegida', [
                'shown' => UsagePropertyDTO::boolean(),
            ]),
            new UsageEventDefinitionDTO('achievements.featured.changed', 'Logros destacados', [
                'featured_bucket' => UsagePropertyDTO::bucket(),
            ]),
            new UsageEventDefinitionDTO('achievements.recognition.given', 'Reconocimiento dado'),
        ];
    }

    /**
     * Whether two lists of featured ids hold the same achievements, whatever their order.
     *
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    public static function sameFeatured(array $before, array $after): bool
    {
        sort($before);
        sort($after);

        return $before === $after;
    }
}
