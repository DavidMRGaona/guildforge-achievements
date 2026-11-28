<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\Recognitions;

use App\Domain\Profiles\ProfileBadgeColour;
use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Achievements\Application\Services\StarterRecognitionTypesInterface;
use Modules\Achievements\Domain\Recognitions\RecognitionAudience;
use Modules\Achievements\Infrastructure\Persistence\Eloquent\Models\RecognitionTypeModel;

/**
 * The texts live in `lang/<locale>/starter.php` under `recognitions`, copied when created.
 */
final readonly class StarterRecognitionTypes implements StarterRecognitionTypesInterface
{
    /**
     * Starter key => [icon, colour, who it is for], in the order they are created. Only new types
     * take the audience: one a site already has keeps its own (#45).
     *
     * @var array<string, array{string, ProfileBadgeColour, RecognitionAudience}>
     */
    private const array TYPES = [
        'great_storytelling' => ['scroll-text', ProfileBadgeColour::Violet, RecognitionAudience::Directors],
        'good_companion' => ['handshake', ProfileBadgeColour::Sky, RecognitionAudience::Players],
        'helps_newcomers' => ['sprout', ProfileBadgeColour::Green, RecognitionAudience::Both],
        'great_atmosphere' => ['flame', ProfileBadgeColour::Amber, RecognitionAudience::Both],
    ];

    public function install(): array
    {
        $created = [];

        foreach (self::TYPES as $key => [$icon, $colour, $audience]) {
            if (RecognitionTypeModel::query()->where('starter_key', $key)->exists()) {
                continue;
            }

            try {
                new RecognitionTypeModel()->forceFill([
                    'name' => (string) __('achievements::starter.recognitions.'.$key),
                    'icon' => $icon,
                    'colour' => $colour->value,
                    'is_active' => true,
                    'audience' => $audience->value,
                    'starter_key' => $key,
                ])->save();
            } catch (UniqueConstraintViolationException) {
                // Another install created it meanwhile
                continue;
            }

            $created[] = $key;
        }

        return $created;
    }
}
