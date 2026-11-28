<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Recognitions;

use App\Application\Profiles\Services\VisibleProfilesInterface;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use App\Infrastructure\Seo\CloudinaryImageUrlBuilder;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Infrastructure\Leaderboard\LeaderboardProfiles;

/**
 * Who among some accounts the viewer may be shown as a person to recognise (#11): a profile the
 * core lets the viewer see (VisibleProfilesInterface: deactivated, anonymized, hidden or stricter
 * profiles go), with a public name, and not hiding their achievements. Never decided by hand: the
 * rule and what the profile shows are the core's.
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
    ) {}

    /**
     * @param  list<string>  $userIds  account ids in lower case
     * @return array<string, array{handle: string, publicName: string, profileUrl: string, avatarUrl: string|null}>
     */
    public function among(array $userIds, Authenticatable $viewer): array
    {
        if ($userIds === []) {
            return [];
        }

        $visible = $this->profiles->visibleTo($userIds, $viewer);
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

        $visible = $this->profiles->visibleTo($userIds, $viewer);
        $named = [];

        foreach (array_chunk($userIds, self::ACCOUNTS_PER_QUERY) as $chunk) {
            // Soft-deleted (deactivated) accounts are left out by the query itself
            foreach (UserModel::query()->whereKey($chunk)->whereNull('anonymized_at')->get(['id', 'display_name']) as $account) {
                $name = trim((string) $account->display_name);

                if ($name === '') {
                    continue;
                }

                $userId = strtolower((string) $account->id);
                $handle = $visible[$userId]->handle ?? null;

                $named[$userId] = [
                    'publicName' => $name,
                    'profileUrl' => $handle === null ? null : route('profiles.show', ['handle' => $handle], absolute: false),
                ];
            }
        }

        return $named;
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
