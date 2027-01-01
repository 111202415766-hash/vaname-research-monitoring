<?php

namespace Tests\Unit;

use App\Services\SamplePopulationFeedback;
use PHPUnit\Framework\TestCase;

class SamplePopulationFeedbackTest extends TestCase
{
    private SamplePopulationFeedback $feedback;

    protected function setUp(): void
    {
        $this->feedback = new SamplePopulationFeedback();
    }

    public function testDisplaysProportionWithoutUnconfiguredWarningThreshold(): void
    {
        $result = $this->feedback->assess(10, 98, null, 'berat');

        self::assertSame(10, $result['sample_count']);
        self::assertEqualsWithDelta(10.2040816, $result['proportion_percent'], 0.000001);
        self::assertFalse($result['high_warning']);
        self::assertNull($result['error']);
    }

    public function testConfiguredThresholdWarnsWithoutBlocking(): void
    {
        $result = $this->feedback->assess(89, 98, 80.0, 'berat');

        self::assertEqualsWithDelta(90.8163265, $result['proportion_percent'], 0.000001);
        self::assertTrue($result['high_warning']);
        self::assertNull($result['error']);
    }

    public function testPopulationSizedSampleShowsOneHundredPercentWarning(): void
    {
        $result = $this->feedback->assess(98, 98, 80.0, 'panjang');

        self::assertSame(100.0, $result['proportion_percent']);
        self::assertTrue($result['high_warning']);
        self::assertNull($result['error']);
    }

    public function testLeadingZeroCountRemainsAValidInteger(): void
    {
        $result = $this->feedback->assess('089', 98, 80.0, 'berat');

        self::assertSame(89, $result['sample_count']);
        self::assertTrue($result['high_warning']);
        self::assertNull($result['error']);
    }

    public function testSampleLargerThanPopulationIsBlocking(): void
    {
        $result = $this->feedback->assess(105, 98, 80.0, 'berat');

        self::assertStringContainsString('tidak boleh melebihi', $result['error']);
        self::assertFalse($result['high_warning']);
    }

    public function testNonPositiveOrNonIntegerCountsAreBlocking(): void
    {
        foreach ([-1, 0, '10.5'] as $count) {
            $result = $this->feedback->assess($count, 98, 80.0, 'berat');
            self::assertNotNull($result['error']);
        }
    }

    public function testWeightAndLengthCountsAreAssessedIndependently(): void
    {
        $weight = $this->feedback->assess(89, 98, 80.0, 'berat');
        $length = $this->feedback->assess(10, 98, 80.0, 'panjang');

        self::assertTrue($weight['high_warning']);
        self::assertFalse($length['high_warning']);
        self::assertSame(89, $weight['sample_count']);
        self::assertSame(10, $length['sample_count']);
    }
}
