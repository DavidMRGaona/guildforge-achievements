<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Services\PersonalDataSourceRegistryInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Modules\ModuleTestCase;

/**
 * Every source describes itself in the languages of the site (achievements#89). The contract refuses a
 * text that is too long, and one source that fails keeps everybody from getting a copy of their data.
 */
final class PersonalDataDescriptionsTest extends ModuleTestCase
{
    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    #[TestWith(['es'])]
    #[TestWith(['en'])]
    public function test_every_source_describes_itself(string $locale): void
    {
        app()->setLocale($locale);
        $sources = array_filter(
            $this->app->make(PersonalDataSourceRegistryInterface::class)->all(),
            static fn ($registration): bool => $registration->module === 'achievements',
        );
        $this->assertCount(5, $sources);

        foreach ($sources as $registration) {
            $source = $this->app->make($registration->class);

            foreach ($source->describe() as $category) {
                foreach ([$source->label(), $category->label, $category->purpose] as $text) {
                    $this->assertStringNotContainsString('achievements::', $text, $registration->key);
                }
            }
        }
    }
}
