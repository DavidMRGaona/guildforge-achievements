<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\PersonalData;

/**
 * Kinds, roles and origins in words. One this release does not know (a newer source, say) reads as
 * something general, never as its technical key.
 */
final class ExportedLabels
{
    public static function kind(string $kind): string
    {
        return self::label('achievements::personal_data.kinds.', $kind);
    }

    public static function role(string $role): string
    {
        return self::label('achievements::personal_data.roles.', $role);
    }

    public static function source(string $source): string
    {
        return self::label('achievements::personal_data.sources.', $source);
    }

    private static function label(string $group, string $key): string
    {
        $label = __($group.$key);

        return is_string($label) && $label !== $group.$key ? $label : (string) __($group.'other');
    }
}
