<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Leaderboard;

use App\Application\Profiles\DTOs\VisibleProfileDTO;
use App\Application\Profiles\Services\VisibleProfilesInterface;
use App\Application\Profiles\Services\VisibleProfilesOrFailInterface;
use App\Domain\Profiles\Exceptions\VisibleProfilesUnavailableException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Container\Container;

/**
 * The profiles among some accounts a viewer may see, as the core's profile page decides
 * (VisibleProfilesOrFailInterface, core#840 and core#871): what the leaderboard and the recognitions
 * name and link. Hidden, deactivated or anonymized profiles, accounts without a profile row and, for
 * anybody but the owner, profiles without a public name never come back. A read that fails throws,
 * never an emptier list, so «nobody» always means nobody and a caller decides what a failure shows.
 *
 * The contract is resolved per call, as the core binds it per request or job.
 */
final readonly class LeaderboardProfiles
{
    public function __construct(
        private Container $container,
    ) {}

    /**
     * @param  list<string>  $userIds  account ids in lower case
     * @return array<string, VisibleProfileDTO> by account id in lower case, in the order asked
     *
     * @throws VisibleProfilesUnavailableException when any chunk cannot be read: never a part of the list
     */
    public function visibleTo(array $userIds, ?Authenticatable $viewer): array
    {
        $profiles = $this->container->make(VisibleProfilesOrFailInterface::class);
        $visible = [];

        // The contract takes at most MAX_IDS accounts a call and refuses more: never cut in silence
        foreach (array_chunk($userIds, VisibleProfilesInterface::MAX_IDS) as $chunk) {
            foreach ($profiles->amongOrFail($chunk, $viewer) as $profile) {
                $visible[$profile->userId] = $profile;
            }
        }

        return $visible;
    }
}
