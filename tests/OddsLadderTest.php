<?php

declare(strict_types=1);

namespace GryfOSS\Tests\Odds;

use PHPUnit\Framework\TestCase;
use GryfOSS\Odds\OddsLadder;

/**
 * Class OddsLadderTest.
 */
class OddsLadderTest extends TestCase
{
    private OddsLadder $oddsLadder;

    protected function setUp(): void
    {
        $this->oddsLadder = new OddsLadder();
    }

    public function testDecimalToFractionalWithinLadder(): void
    {
        // Test various fixed precision integer values that should map to ladder values
        $this->assertEquals('1/50', $this->oddsLadder->decimalToFractional(102)); // 1.02
        $this->assertEquals('1/50', $this->oddsLadder->decimalToFractional(101)); // 1.01 - Should use 1.02 threshold
        $this->assertEquals('1/33', $this->oddsLadder->decimalToFractional(103)); // 1.03
        $this->assertEquals('1/25', $this->oddsLadder->decimalToFractional(104)); // 1.04
        $this->assertEquals('1/2', $this->oddsLadder->decimalToFractional(150)); // 1.50
        $this->assertEquals('1/1', $this->oddsLadder->decimalToFractional(200)); // 2.00
        $this->assertEquals('9/1', $this->oddsLadder->decimalToFractional(1000)); // 10.00
    }

    public function testDecimalToFractionalAtThresholds(): void
    {
        // Test exact threshold values
        $this->assertEquals('1/20', $this->oddsLadder->decimalToFractional(105)); // 1.05
        $this->assertEquals('1/10', $this->oddsLadder->decimalToFractional(110)); // 1.10
        $this->assertEquals('1/4', $this->oddsLadder->decimalToFractional(125)); // 1.25
        $this->assertEquals('3/2', $this->oddsLadder->decimalToFractional(250)); // 2.50
        $this->assertEquals('3/1', $this->oddsLadder->decimalToFractional(400)); // 4.00
    }

    public function testDecimalToFractionalBelowThresholds(): void
    {
        // Test values just below thresholds
        $this->assertEquals('1/50', $this->oddsLadder->decimalToFractional(102)); // 1.02 (rounded from 1.019)
        $this->assertEquals('1/25', $this->oddsLadder->decimalToFractional(104)); // 1.04 (rounded from 1.039)
        $this->assertEquals('1/2', $this->oddsLadder->decimalToFractional(149)); // 1.49
        $this->assertEquals('1/1', $this->oddsLadder->decimalToFractional(199)); // 1.99
    }

    public function testDecimalToFractionalFallback(): void
    {
        // Test values that exceed the ladder (should use fallback conversion)
        $this->assertEquals('10/1', $this->oddsLadder->decimalToFractional(1100)); // 11.00
        $this->assertEquals('19/1', $this->oddsLadder->decimalToFractional(2000)); // 20.00
        $this->assertEquals('49/1', $this->oddsLadder->decimalToFractional(5000)); // 50.00
        $this->assertEquals('99/1', $this->oddsLadder->decimalToFractional(10000)); // 100.00
    }

    public function testDecimalToFractionalWithDecimalValues(): void
    {
        // Test non-integer fallback values
        $this->assertEquals('10/1', $this->oddsLadder->decimalToFractional(1150)); // 11.50 -> 10/1
        $this->assertEquals('14/1', $this->oddsLadder->decimalToFractional(1525)); // 15.25 -> 14/1
    }



    public function testGetLadder(): void
    {
        // Use reflection to test protected method
        $reflection = new \ReflectionClass($this->oddsLadder);
        $getLadderMethod = $reflection->getMethod('getLadder');
        $getLadderMethod->setAccessible(true);

        $ladder = $getLadderMethod->invoke($this->oddsLadder);

        $this->assertIsArray($ladder);
        $this->assertNotEmpty($ladder);

        // Test some key entries
        $this->assertEquals('1/50', $ladder[102]);
        $this->assertEquals('1/2', $ladder[150]);
        $this->assertEquals('1/1', $ladder[200]);
        $this->assertEquals('9/1', $ladder[1000]);
    }

    public function testFallbackConversion(): void
    {
        // Use reflection to test protected method
        $reflection = new \ReflectionClass($this->oddsLadder);
        $fallbackMethod = $reflection->getMethod('fallbackConversion');
        $fallbackMethod->setAccessible(true);

        $this->assertEquals('10/1', $fallbackMethod->invoke($this->oddsLadder, 1100)); // 11.00
        $this->assertEquals('19/1', $fallbackMethod->invoke($this->oddsLadder, 2000)); // 20.00
        $this->assertEquals('49/1', $fallbackMethod->invoke($this->oddsLadder, 5000)); // 50.00
    }
}
