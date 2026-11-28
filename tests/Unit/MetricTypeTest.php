<?php

declare(strict_types=1);

namespace Modules\Achievements\Tests\Unit;

use Modules\Achievements\Domain\Rules\MetricType;
use PHPUnit\Framework\TestCase;

final class MetricTypeTest extends TestCase
{
    public function test_only_metrics_measured_over_the_persons_own_facts_read_them(): void
    {
        $reads = [];

        foreach (MetricType::cases() as $metric) {
            $reads[$metric->value] = $metric->readsOwnFacts();
        }

        $this->assertSame([
            'count' => true,
            'distinct' => true,
            'years' => true,
            'people' => false,
            'recognitions' => false,
            'mentor' => false,
            'manual' => true,
        ], $reads);
    }
}
