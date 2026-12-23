<?php

declare(strict_types=1);

namespace Modules\Achievements\Infrastructure\PersonalData;

use App\Application\Services\TimezoneServiceInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * When things happened, in a person's copy: the instant, or only its month where the day would say
 * more than the person may know (ShownToOthersRule, recognitions received).
 */
final readonly class ExportedMoments
{
    public function __construct(
        private TimezoneServiceInterface $timezone,
    ) {}

    public function iso(DateTimeInterface $instant): ?string
    {
        return $this->timezone->iso($instant);
    }

    public function text(DateTimeInterface $instant): string
    {
        return $this->timezone->format($instant);
    }

    public function day(DateTimeInterface $instant): string
    {
        return $this->timezone->format($instant, 'd/m/Y');
    }

    /** `2026-11`, in the display zone */
    public function month(DateTimeInterface $instant): string
    {
        return $this->timezone->format($instant, 'Y-m');
    }

    public function monthText(DateTimeInterface $instant): string
    {
        $shown = Carbon::instance($this->timezone->toDisplay($instant));
        $shown->locale(app()->getLocale());

        return __('achievements::personal_data.month', ['month' => $shown->translatedFormat('F'), 'year' => $shown->format('Y')]);
    }
}
