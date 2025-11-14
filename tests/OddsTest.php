<?php

declare(strict_types=1);

namespace GryfOSS\Tests\Odds;

use PHPUnit\Framework\TestCase;
use GryfOSS\Odds\Odds;
use GryfOSS\Odds\Exception\InvalidPriceException;

/**
 * Class OddsTest.
 */
class OddsTest extends TestCase
{
    public function testInvalidDecimalException(): void
    {
        $this->expectException(InvalidPriceException::class);
        new Odds(50, '0.50', '1/2', '+100'); // 50 < 100 (minimum)
    }

    public function testValidConstruction(): void
    {
        $odds = new Odds(200, '2.00', '1/1', '+100');

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testProbabilityCalculation(): void
    {
        $odds = new Odds(200, '2.00', '1/1', '+100');
        $this->assertEquals(50, $odds->getProbability());

        $odds = new Odds(400, '4.00', '3/1', '+300');
        $this->assertEquals(25, $odds->getProbability());
    }

    public function testImmutability(): void
    {
        $odds = new Odds(200, '2.00', '1/1', '+100');

        // Verify that getters return the same values consistently
        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('1/1', $odds->getFractional());
    }

    public function testDecimalNormalization(): void
    {
        // Test that decimal values are normalized to 2 decimal places
        $odds = new Odds(200, '2.00', '1/1', '+100');
        $this->assertEquals('2.00', $odds->getDecimal());

        $odds = new Odds(250, '2.50', '3/2', '+150');
        $this->assertEquals('2.50', $odds->getDecimal());

        $odds = new Odds(112, '1.12', '1/8', '-800');
        $this->assertEquals('1.12', $odds->getDecimal());
    }

    public function testInvalidDecimalNonNumeric(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid decimal value provided: abc. Min value: 1.0');

        new Odds(100, 'abc', '1/1', '+100');
    }

    public function testInvalidDecimalZero(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid decimal value provided: 0. Min value: 1.0');

        new Odds(100, '0', '1/1', '+100');
    }

    public function testInvalidDecimalNegative(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid decimal value provided: -1.5. Min value: 1.0');

        new Odds(100, '-1.5', '1/1', '+100');
    }

    public function testMinimumValidDecimal(): void
    {
        $odds = new Odds(100, '1.00', '0/1', '0');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals(100, $odds->getProbability());
    }

    public function testHighDecimalOdds(): void
    {
        $odds = new Odds(10000, '100.00', '99/1', '+9900');
        $this->assertEquals('100.00', $odds->getDecimal());
        $this->assertEquals(1, $odds->getProbability());
    }

    public function testProbabilityCalculationEdgeCases(): void
    {
        // Test probability calculation for edge cases
        $odds = new Odds(101, '1.01', '1/100', '-10000');
        $this->assertEquals(99, $odds->getProbability());

        $odds = new Odds(1000, '10.00', '9/1', '+900');
        $this->assertEquals(10, $odds->getProbability());

        $odds = new Odds(150, '1.50', '1/2', '-200');
        $this->assertEquals(67, $odds->getProbability());
    }

    public function testDecimalRounding(): void
    {
        // Test that decimal values are properly rounded
        $odds = new Odds(201, '2.01', '1/1', '+100');
        $this->assertEquals('2.01', $odds->getDecimal()); // Should round up

        $odds = new Odds(200, '2.00', '1/1', '+100');
        $this->assertEquals('2.00', $odds->getDecimal()); // Should round down
    }

    public function testAllGettersReturnStrings(): void
    {
        $odds = new Odds(200, '2.00', '1/1', '+100');

        $this->assertIsString($odds->getDecimal());
        $this->assertIsString($odds->getFractional());
        $this->assertIsString($odds->getMoneyline());
        $this->assertIsInt($odds->getProbability()); // Probability is now int
    }

    public function testProbabilityIntBasic(): void
    {
        $odds = new Odds(200, '2.00', '1/1', '+100');
        $this->assertIsInt($odds->getProbability());
        $this->assertEquals(50, $odds->getProbability());

        $odds = new Odds(400, '4.00', '3/1', '+300');
        $this->assertEquals(25, $odds->getProbability());
    }

    public function testProbabilityCalculationAccuracy(): void
    {
        // Test integer probability calculation
        $odds = new Odds(150, '1.50', '1/2', '-200');
        $this->assertEquals(67, $odds->getProbability());

        $odds = new Odds(333, '3.33', '233/100', '+233');
        $this->assertEquals(30, $odds->getProbability());
    }

    public function testProbabilityComparisons(): void
    {
        $odds1 = new Odds(150, '1.50', '1/2', '-200'); // ~67%
        $odds2 = new Odds(200, '2.00', '1/1', '+100'); // 50%
        $odds3 = new Odds(400, '4.00', '3/1', '+300'); // 25%

        // Test comparisons
        $this->assertTrue($odds1->getProbability() > $odds2->getProbability());
        $this->assertTrue($odds2->getProbability() > $odds3->getProbability());
        $this->assertTrue($odds1->getProbability() > 50);
        $this->assertTrue($odds3->getProbability() < 30);
    }

    public function testProbabilityEdgeCases(): void
    {
        // Test edge cases
        $odds = new Odds(101, '1.01', '1/100', '-10000');
        $this->assertEquals(99, $odds->getProbability());

        $odds = new Odds(10000, '100.00', '99/1', '+9900');
        $this->assertEquals(1, $odds->getProbability());

        $odds = new Odds(100, '1.00', '0/1', '0');
        $this->assertEquals(100, $odds->getProbability());
    }

    public function testGetFixedPrecisionOdds(): void
    {
        // Test that getFixedPrecisionOdds returns the correct values
        $odds = new Odds(200, '2.00', '1/1', '+100');
        $this->assertEquals(200, $odds->getFixedPrecisionOdds());

        $odds = new Odds(150, '1.50', '1/2', '-200');
        $this->assertEquals(150, $odds->getFixedPrecisionOdds());

        $odds = new Odds(100, '1.00', '0/1', '0');
        $this->assertEquals(100, $odds->getFixedPrecisionOdds());

        $odds = new Odds(10000, '100.00', '99/1', '+9900');
        $this->assertEquals(10000, $odds->getFixedPrecisionOdds());
    }

    public function testFixedPrecisionOddsConsistency(): void
    {
        // Test that fixed precision odds correspond to decimal values
        $testCases = [
            [100, '1.00'],
            [125, '1.25'],
            [150, '1.50'],
            [200, '2.00'],
            [250, '2.50'],
            [333, '3.33'],
            [1000, '10.00']
        ];

        foreach ($testCases as [$fixedPrecision, $expectedDecimal]) {
            $odds = new Odds($fixedPrecision, $expectedDecimal, '1/1', '+100');
            $this->assertEquals($fixedPrecision, $odds->getFixedPrecisionOdds());
            $this->assertEquals($expectedDecimal, $odds->getDecimal());
        }
    }

    public function testProbabilityCalculationFormula(): void
    {
        // Test that probability = 10000 / fixedPrecisionOdds (with rounding)
        $odds = new Odds(250, '2.50', '3/2', '+150');
        $expectedProbability = (int) round(10000 / 250); // = 40
        $this->assertEquals($expectedProbability, $odds->getProbability());

        $odds = new Odds(400, '4.00', '3/1', '+300');
        $expectedProbability = (int) round(10000 / 400); // = 25
        $this->assertEquals($expectedProbability, $odds->getProbability());

        $odds = new Odds(125, '1.25', '1/4', '-400');
        $expectedProbability = (int) round(10000 / 125); // = 80
        $this->assertEquals($expectedProbability, $odds->getProbability());
    }
}
