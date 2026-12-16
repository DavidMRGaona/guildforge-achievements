<?php

declare(strict_types=1);

namespace Modules\Achievements\Http\Controllers;

use App\Application\Analytics\Services\UsagePublisherInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Achievements\Domain\Repositories\AchievementPreferencesRepositoryInterface;
use Modules\Achievements\Http\Requests\UpdateProfileAchievementsRequest;
use Modules\Achievements\Infrastructure\Support\AchievementUsageEvents;

/**
 * Saves the owner's choices and goes back to the profile, which draws them again (the section, the
 * count, the level and the badges under the name). What is shown and whether to appear in the
 * leaderboard are saved together or not at all.
 */
final class ProfileAchievementsController extends Controller
{
    public function update(
        UpdateProfileAchievementsRequest $request,
        AchievementPreferencesRepositoryInterface $preferences,
        ConnectionInterface $db,
        UsagePublisherInterface $usage,
    ): RedirectResponse {
        $db->transaction(static function () use ($request, $preferences, $usage): void {
            $before = $preferences->find($request->ownerId());
            $featured = $request->featuredIds();

            $preferences->saveShowcase($request->ownerId(), $request->hidden(), $featured);

            // «Aparecer en la clasificación» from the section too (#10); left out, it stays as it was
            $appears = $request->leaderboard();

            if ($appears !== null) {
                $preferences->saveChoices($request->ownerId(), announceRare: null, inLeaderboard: $appears);
            }

            // Usage events (core#943): only what really changed, and never which achievements
            if ($before->hidden !== $request->hidden()) {
                $usage->record('achievements.visibility.changed', ['hidden' => $request->hidden()]);
            }

            if ($appears !== null && $before->inLeaderboard !== $appears) {
                $usage->record('achievements.leaderboard.changed', ['shown' => $appears]);
            }

            if (! AchievementUsageEvents::sameFeatured($before->featured, $featured)) {
                $usage->record('achievements.featured.changed', ['featured_bucket' => count($featured)]);
            }
        });

        return back(303);
    }
}
