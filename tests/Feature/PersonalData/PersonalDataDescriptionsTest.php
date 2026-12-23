<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Feature\PersonalData;

use App\Application\PersonalData\Contracts\PersonalDataSourceInterface;
use Modules\Achievements\AchievementsServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Modules\ModuleTestCase;

/**
 * Every source describes itself in both languages (#89). The core refuses a text over its limit, and a
 * source that fails takes the whole copy of anybody's data with it; the contract tests only run in one.
 */
final class PersonalDataDescriptionsTest extends ModuleTestCase
{
    protected ?string $moduleName = 'achievements';

    protected bool $autoEnableModule = true;

    #[DataProvider('locales')]
    public function test_every_source_describes_itself(string $locale): void
    {
        $this->app->setLocale($locale);
        $sources = new AchievementsServiceProvider($this->app)->registerPersonalDataSources();
        $this->assertNotSame([], $sources);

        foreach ($sources as $class) {
            $source = $this->app->make($class);
            $this->assertInstanceOf(PersonalDataSourceInterface::class, $source);
            $this->assertStringNotContainsString('achievements::', $source->label(), $class);

            $categories = $source->describe();
            $this->assertNotSame([], $categories, $class);
            foreach ($categories as $category) {
                // A missing text would show its key
                $this->assertStringNotContainsString('achievements::', $category->label.$category->purpose, $class);
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function locales(): iterable
    {
        yield 'Spanish' => ['es'];
        yield 'English' => ['en'];
    }
}
