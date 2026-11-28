<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Support;

use App\Application\Activity\DTOs\ActivityFactDTO;
use App\Application\Activity\DTOs\ActivitySubjectDTO;
use App\Domain\Activity\ActivityKind;
use Illuminate\Contracts\Auth\Authenticatable;
use Tests\Support\Activity\FakeActivitySource;

/**
 * A `campaign` source whose subjects a test writes beforehand, as the game-tables campaigns report
 * them: whoever created it, whoever runs it and the players, each a fact of their own.
 */
final class CampaignActivitySource extends FakeActivitySource
{
    public const string TYPE = 'achievements.campaigns';

    /** @var array<string, list<ActivityFactDTO>> */
    private static array $subjects = [];

    public static function reset(): void
    {
        self::$subjects = [];
    }

    /**
     * @param  list<ActivityFactDTO>  $facts
     */
    public static function put(string $subjectId, array $facts): void
    {
        self::$subjects[$subjectId] = $facts;
    }

    public function type(): string
    {
        return self::TYPE;
    }

    public function kind(): ActivityKind
    {
        return ActivityKind::Campaign;
    }

    public function label(): string
    {
        return 'Campañas de prueba';
    }

    public function facts(string $subjectId): array
    {
        return self::$subjects[$subjectId] ?? [];
    }

    public function describe(array $subjectIds, ?Authenticatable $viewer): array
    {
        $described = [];

        foreach ($subjectIds as $id) {
            if (isset(self::$subjects[$id])) {
                $described[$id] = new ActivitySubjectDTO($id, 'Campaña '.$id, '/campanas/'.$id);
            }
        }

        return $described;
    }
}
