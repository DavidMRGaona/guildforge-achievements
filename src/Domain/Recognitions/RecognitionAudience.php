<?php

declare(strict_types=1);

namespace Modules\Achievements\Domain\Recognitions;

use App\Domain\Activity\ActivityRole;

/**
 * Who a recognition type is for (#45), by the receiver's role in that session or campaign: what
 * is thanked to whoever ran it is not always what is thanked to whoever played. Somebody who
 * played and directed may get the types of both.
 */
enum RecognitionAudience: string
{
    case Directors = 'directors';
    case Players = 'players';
    case Both = 'both';

    /**
     * @param  list<string>  $roles  the receiver's roles in the subject (ActivityRole values)
     */
    public function admitsAny(array $roles): bool
    {
        return match ($this) {
            self::Directors => in_array(ActivityRole::Director->value, $roles, true),
            self::Players => in_array(ActivityRole::Player->value, $roles, true),
            self::Both => array_any($roles, RecognitionWindow::recognisesRole(...)),
        };
    }
}
