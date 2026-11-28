<?php

declare(strict_types=1);

namespace Modules\Achievements\Domain\Recognitions;

/**
 * A kind of recognition as the site shows it: its name and the core's badge icon and colour, and
 * who it is for (#45). A null audience is a stored value this version does not know: the type is
 * then given to nobody, never to everybody.
 */
final readonly class RecognitionType
{
    public function __construct(
        public string $id,
        public string $name,
        public string $icon,
        public string $colour,
        public bool $active,
        public ?RecognitionAudience $audience = RecognitionAudience::Both,
    ) {}

    /**
     * @param  list<string>  $roles  the receiver's roles in the subject (ActivityRole values)
     */
    public function admitsAny(array $roles): bool
    {
        return $this->audience?->admitsAny($roles) ?? false;
    }
}
