<?php

declare(strict_types=1);

namespace Modules\Achievements\Application\Exceptions;

use RuntimeException;

/**
 * The core could not tell whose profiles the giver may see (core#871), so it is unknown whom they
 * could recognise: nobody is offered and nothing can be given, and the page says it cannot show
 * them now instead of «nobody to recognise». No cause and no previous exception: nothing about the
 * people asked about reaches a log.
 */
final class RecognisablePeopleUnavailableException extends RuntimeException
{
    public static function profilesUnreadable(): self
    {
        return new self('The profiles of the people to recognise could not be read: nobody is offered.');
    }
}
