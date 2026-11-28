<?php

declare(strict_types=1);

namespace Modules\Achievements\Application\DTOs;

/**
 * Somebody the giver may recognise for a subject: never the account id, only what their profile
 * shows the giver (public name, address, avatar), the type already given, if any, and the active
 * types their role in the subject lets them get (#45).
 */
final readonly class RecognisablePersonDTO
{
    public function __construct(
        public string $handle,
        public string $publicName,
        public string $profileUrl,
        public ?string $avatarUrl,
        public ?string $givenTypeId,
        /** @var list<string> */
        public array $typeIds = [],
    ) {}

    /**
     * @return array{handle: string, publicName: string, profileUrl: string, avatarUrl: string|null, givenTypeId: string|null, typeIds: list<string>}
     */
    public function toArray(): array
    {
        return [
            'handle' => $this->handle,
            'publicName' => $this->publicName,
            'profileUrl' => $this->profileUrl,
            'avatarUrl' => $this->avatarUrl,
            'givenTypeId' => $this->givenTypeId,
            'typeIds' => $this->typeIds,
        ];
    }
}
