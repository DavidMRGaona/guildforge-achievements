<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Recognitions;

use App\Application\Profiles\DTOs\VisibleProfileDTO;
use App\Application\Profiles\Services\VisibleProfilesInterface;
use App\Domain\Profiles\Exceptions\VisibleProfilesUnavailableException;
use App\Domain\Profiles\PublicName;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use App\Infrastructure\Seo\CloudinaryImageUrlBuilder;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Achievements\Application\Exceptions\RecognisablePeopleUnavailableException;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Infrastructure\Leaderboard\LeaderboardProfiles;
use Modules\Achievements\Infrastructure\Support\AchievementWarnings;

/**
 * Who among some accounts the viewer may be shown as a person to recognise (#11): a profile the
 * core lets the viewer see (VisibleProfilesOrFailInterface: deactivated, anonymized, hidden or
 * stricter profiles go), with a public name, and not hiding their achievements. Never decided by
 * hand: the rule and what the profile shows are the core's.
 *
 * When the core cannot tell (core#871) it fails closed, warned once a day with what happens in
 * each place: among() throws, so nobody is offered (and nothing can be given) and the caller can
 * say so instead of «nobody to recognise»; named() keeps the other person's name but drops the
 * link to their profile.
 */
final readonly class RecognisablePeople
{
    private const int AVATAR_SIZE = 64;

    /** Accounts whose names are read in one query: as many as the core's contract takes at once */
    private const int ACCOUNTS_PER_QUERY = VisibleProfilesInterface::MAX_IDS;

    public function __construct(
        private LeaderboardProfiles $profiles,
        private AchievementPreferencesRepositoryInterface $preferences,
        private CloudinaryImageUrlBuilder $cloudinary,
        private AchievementWarnings $warnings,
    ) {}

    /**
     * @param  list<string>  $userIds  account ids in lower case
     * @return array<string, array{handle: string, publicName: string, profileUrl: string, avatarUrl: string|null}>
     *
     * @throws RecognisablePeopleUnavailableException when the core cannot tell: never an emptier list
     */
    public function among(array $userIds, Authenticatable $viewer): array
    {
        if ($userIds === []) {
            return [];
        }

        $visible = $this->visibleTo($userIds, $viewer);

        // Unknown: nobody, never somebody the viewer might not see, and never «nobody» either
        if ($visible === null) {
            $this->warnings->warn('recognitions_profiles_unavailable', '[Achievements] The profiles of the people to recognise could not be read; nobody is offered.', [
                'reason' => 'recognitions_profiles_unavailable',
                'exception' => VisibleProfilesUnavailableException::class,
            ]);

            throw RecognisablePeopleUnavailableException::profilesUnreadable();
        }

        $people = [];

        foreach ($this->preferences->forUsers(array_map(strval(...), array_keys($visible))) as $userId => $choices) {
            $profile = $visible[$userId] ?? null;

            if ($choices->hidden || $profile === null || $profile->publicName === null) {
                continue;
            }

            $people[$userId] = [
                'handle' => $profile->handle,
                'publicName' => $profile->publicName,
                'profileUrl' => route('profiles.show', ['handle' => $profile->handle], absolute: false),
                'avatarUrl' => $this->avatar($profile->avatarPublicId),
            ];
        }

        return $people;
    }

    /**
     * The public name of each account that has one (not deactivated nor anonymized), whatever its
     * profile's visibility: the other side of the owner's own recognitions, who gave one to the
     * owner or was picked by them. The profile link only while the owner may see that profile.
     *
     * The name is the account's own public name (`display_name`, what the profile page shows): the
     * core's contract gives none for a profile the owner may not see, and the owner already knows it.
     *
     * @param  list<string>  $userIds  account ids in lower case
     * @return array<string, array{publicName: string, profileUrl: string|null}>
     */
    public function named(array $userIds, Authenticatable $viewer): array
    {
        if ($userIds === []) {
            return [];
        }

        $visible = $this->visibleTo($userIds, $viewer);

        // Unknown: names only, no link to a profile the owner might not see
        if ($visible === null) {
            $this->warnings->warn('recognitions_profile_links_unavailable', '[Achievements] The profiles of the people named in one\'s own recognitions could not be read; their names are shown without a link to their profiles.', [
                'reason' => 'recognitions_profile_links_unavailable',
                'exception' => VisibleProfilesUnavailableException::class,
            ]);

            $visible = [];
        }
        $named = [];

        foreach (array_chunk($userIds, self::ACCOUNTS_PER_QUERY) as $chunk) {
            // Soft-deleted (deactivated) accounts are left out by the query itself
            foreach (UserModel::query()->whereKey($chunk)->whereNull('anonymized_at')->get(['id', 'display_name']) as $account) {
                if (PublicName::isMissing($account->display_name)) {
                    continue;
                }

                $userId = strtolower((string) $account->id);
                $handle = $visible[$userId]->handle ?? null;

                $named[$userId] = [
                    'publicName' => trim((string) $account->display_name),
                    'profileUrl' => $handle === null ? null : route('profiles.show', ['handle' => $handle], absolute: false),
                ];
            }
        }

        return $named;
    }

    /**
     * @param  list<string>  $userIds
     * @return array<string, VisibleProfileDTO>|null null when the core cannot tell; each caller warns
     *                                               with what that means where it asks
     */
    private function visibleTo(array $userIds, Authenticatable $viewer): ?array
    {
        try {
            return $this->profiles->visibleTo($userIds, $viewer);
        } catch (VisibleProfilesUnavailableException) {
            return null;
        }
    }

    private function avatar(?string $publicId): ?string
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }

        $url = $this->cloudinary->avatar($publicId, self::AVATAR_SIZE);

        return $url !== null && str_starts_with($url, 'https://') ? $url : null;
    }
}
