<?php

declare(strict_types=1);

namespace GryfOSS\Tests\Odds;

use PHPUnit\Framework\TestCase;
use GryfOSS\Odds\OddsFactory;
use GryfOSS\Odds\OddsLadder;
use GryfOSS\Odds\CustomOddsLadder;
use GryfOSS\Odds\Exception\InvalidPriceException;

/**
 * Class OddsFactoryTest.
 */
class OddsFactoryTest extends TestCase
{
    private OddsFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new OddsFactory();
    }

    public function testFromDecimal(): void
    {
        $odds = $this->factory->fromDecimal('2.00');

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testFromDecimalWithOddsLadder(): void
    {
        $odds = $this->factory->fromDecimal('1.50');

        $this->assertEquals('1.50', $odds->getDecimal());
        $this->assertEquals('1/2', $odds->getFractional());
        $this->assertEquals('-200', $odds->getMoneyline());
        $this->assertEquals(67, $odds->getProbability());
    }

    public function testFromFixedPrecision(): void
    {
        $odds = $this->factory->fromFixedPrecision(200); // 2.00

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testFromFixedPrecisionWithOddsLadder(): void
    {
        $odds = $this->factory->fromFixedPrecision(150); // 1.50

        $this->assertEquals('1.50', $odds->getDecimal());
        $this->assertEquals('1/2', $odds->getFractional());
        $this->assertEquals('-200', $odds->getMoneyline());
        $this->assertEquals(67, $odds->getProbability());
    }

    public function testFromFixedPrecisionInvalid(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid fixed precision value provided: 50. Min value: 100 (representing 1.00)');
        $this->factory->fromFixedPrecision(50); // Less than 1.00
    }

    public function testFromFixedPrecisionEdgeCases(): void
    {
        // Test minimum valid value
        $odds = $this->factory->fromFixedPrecision(100); // 1.00
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0/1', $odds->getFractional());
        $this->assertEquals('0', $odds->getMoneyline());
        $this->assertEquals(100, $odds->getProbability());
        $this->assertEquals(100, $odds->getFixedPrecisionOdds());

        // Test fractional representation
        $odds = $this->factory->fromFixedPrecision(123); // 1.23
        $this->assertEquals('1.23', $odds->getDecimal());
        $this->assertEquals(123, $odds->getFixedPrecisionOdds());

        // Test large values
        $odds = $this->factory->fromFixedPrecision(10000); // 100.00
        $this->assertEquals('100.00', $odds->getDecimal());
        $this->assertEquals(10000, $odds->getFixedPrecisionOdds());
        $this->assertEquals(1, $odds->getProbability());
    }

    public function testFromFixedPrecisionWithOddsLadders(): void
    {
        // Test with standard odds ladder
        $standardFactory = new OddsFactory(new OddsLadder());
        $odds = $standardFactory->fromFixedPrecision(102); // 1.02
        $this->assertEquals('1.02', $odds->getDecimal());
        $this->assertEquals('1/50', $odds->getFractional());
        $this->assertEquals(102, $odds->getFixedPrecisionOdds());

        // Test with custom odds ladder
        $customFactory = new OddsFactory(new CustomOddsLadder());
        $odds = $customFactory->fromFixedPrecision(120); // 1.20
        $this->assertEquals('1.20', $odds->getDecimal());
        $this->assertEquals('1/5', $odds->getFractional());
        $this->assertEquals(120, $odds->getFixedPrecisionOdds());
    }

    public function testFromDecimalInvalid(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromDecimal('0.5');
    }

    public function testFromFractional(): void
    {
        $odds = $this->factory->fromFractional(1, 1);

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testFromFractionalEvens(): void
    {
        $odds = $this->factory->fromFractional(1, 2);

        $this->assertEquals('1.50', $odds->getDecimal());
        $this->assertEquals('1/2', $odds->getFractional());
        $this->assertEquals('-200', $odds->getMoneyline());
        $this->assertEquals(67, $odds->getProbability());
    }

    public function testFromFractionalInvalidNumerator(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromFractional(-1, 2);
    }

    public function testFromFractionalInvalidDenominator(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromFractional(1, 0);
    }

    public function testFromMoneyline(): void
    {
        $odds = $this->factory->fromMoneyline('100');

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional());
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testFromMoneylineNegative(): void
    {
        $odds = $this->factory->fromMoneyline('-200');

        $this->assertEquals('1.50', $odds->getDecimal());
        $this->assertEquals('1/2', $odds->getFractional());
        $this->assertEquals('-200', $odds->getMoneyline());
        $this->assertEquals(67, $odds->getProbability());
    }

    public function testFromMoneylineEven(): void
    {
        $odds = $this->factory->fromMoneyline('0');

        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0/1', $odds->getFractional());
        $this->assertEquals('0', $odds->getMoneyline());
        $this->assertEquals(100, $odds->getProbability());
    }

    public function testWithCustomOddsLadder(): void
    {
        $oddsLadder = new OddsLadder();
        $factory = new OddsFactory($oddsLadder);

        $odds = $factory->fromDecimal('2.00');

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional()); // From odds ladder
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testDefaultConversionWithoutOddsLadder(): void
    {
        $factory = new OddsFactory(); // No odds ladder injected (default)

        $odds = $factory->fromDecimal('2.00');

        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional()); // Default mathematical conversion
        $this->assertEquals('+100', $odds->getMoneyline());
        $this->assertEquals(50, $odds->getProbability());
    }

    public function testWithCustomOddsLadderExtension(): void
    {
        $customLadder = new CustomOddsLadder();
        $factory = new OddsFactory($customLadder);

        $odds = $factory->fromDecimal('1.90'); // This should find threshold 2.0 and return '1/1'

        $this->assertEquals('1.90', $odds->getDecimal());
        $this->assertEquals('1/1', $odds->getFractional()); // From custom ladder (1.90 <= 2.0 -> '1/1')
        $this->assertEquals('-111.11', $odds->getMoneyline());
        $this->assertEquals(53, $odds->getProbability());
    }

    public function testFromDecimalEdgeCases(): void
    {
        // Test minimum valid decimal
        $odds = $this->factory->fromDecimal('1.00');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0/1', $odds->getFractional());
        $this->assertEquals('0', $odds->getMoneyline());
        $this->assertEquals(100, $odds->getProbability());

        // Test decimal with many digits (should be rounded)
        $odds = $this->factory->fromDecimal('2.005');
        $this->assertEquals('2.01', $odds->getDecimal());
    }

    public function testFromDecimalNonNumeric(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid decimal value provided: abc. Min value: 1.0');

        $this->factory->fromDecimal('abc');
    }

    public function testFromDecimalNegative(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid decimal value provided: -2.0. Min value: 1.0');

        $this->factory->fromDecimal('-2.0');
    }

    public function testBoundaryValues(): void
    {
        // Test exactly at boundary values
        $odds = $this->factory->fromDecimal('1.0');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals(100, $odds->getProbability());

        // Test just above minimum
        $odds = $this->factory->fromDecimal('1.001');
        $this->assertEquals('1.00', $odds->getDecimal()); // Should round down to 1.00

        // Test very high odds
        $odds = $this->factory->fromDecimal('999.99');
        $this->assertEquals('999.99', $odds->getDecimal());
        // For 999.99 (99999 fixed precision), probability = 10000/99999 ≈ 0.1 ≈ 0 when rounded
        $this->assertEquals(0, $odds->getProbability()); // Very small probability rounds to 0
    }

    public function testFromFixedPrecisionBoundaryValues(): void
    {
        // Test exact boundary
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromFixedPrecision(99); // Just below minimum
    }

    public function testFromFixedPrecisionZero(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromFixedPrecision(0);
    }

    public function testFromFixedPrecisionNegative(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->factory->fromFixedPrecision(-100);
    }

    public function testFromFractionalZeroNumerator(): void
    {
        $odds = $this->factory->fromFractional(0, 1);
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0/1', $odds->getFractional());
        $this->assertEquals('0', $odds->getMoneyline());
        $this->assertEquals(100, $odds->getProbability());
    }

    public function testFromFractionalLargeNumbers(): void
    {
        $odds = $this->factory->fromFractional(100, 1);
        $this->assertEquals('101.00', $odds->getDecimal());
        $this->assertEquals('100/1', $odds->getFractional());
        $this->assertEquals('+10000', $odds->getMoneyline());
    }

    public function testFromFractionalInvalidNegativeDenominator(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid denominator provided');

        $this->factory->fromFractional(1, -1);
    }

    public function testFromMoneylineNonNumeric(): void
    {
        $this->expectException(InvalidPriceException::class);
        $this->expectExceptionMessage('Invalid moneyline value provided: abc');

        $this->factory->fromMoneyline('abc');
    }

    public function testFromMoneylinePositiveWithoutSign(): void
    {
        $odds = $this->factory->fromMoneyline('100');
        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('+100', $odds->getMoneyline());
    }

    public function testFromMoneylinePositiveWithSign(): void
    {
        $odds = $this->factory->fromMoneyline('+150');
        $this->assertEquals('2.50', $odds->getDecimal());
        $this->assertEquals('+150', $odds->getMoneyline());
    }

    public function testFromMoneylineVeryHighPositive(): void
    {
        $odds = $this->factory->fromMoneyline('10000');
        $this->assertEquals('101.00', $odds->getDecimal());
        $this->assertEquals('+10000', $odds->getMoneyline());
    }

    public function testFromMoneylineVeryHighNegative(): void
    {
        $odds = $this->factory->fromMoneyline('-10000');
        $this->assertEquals('1.01', $odds->getDecimal());
        $this->assertEquals('-10000', $odds->getMoneyline());
    }

    public function testFromMoneylineDecimalValues(): void
    {
        $odds = $this->factory->fromMoneyline('150.50');
        $this->assertEquals('2.51', $odds->getDecimal());
        $this->assertEquals('+150.50', $odds->getMoneyline());
    }

    public function testFromDecimalStringFormats(): void
    {
        // Test various valid decimal string formats
        $testCases = [
            ['1', '1.00'],
            ['1.0', '1.00'],
            ['1.00', '1.00'],
            ['1.000', '1.00'],
            ['2.5', '2.50'],
            ['2.50', '2.50'],
            ['10', '10.00'],
            ['10.0', '10.00']
        ];

        foreach ($testCases as [$input, $expected]) {
            $odds = $this->factory->fromDecimal($input);
            $this->assertEquals($expected, $odds->getDecimal(), "Failed for input: $input");
        }
    }

    public function testFromMoneylineEdgeFormats(): void
    {
        // Test various moneyline formats
        $odds = $this->factory->fromMoneyline('0.00');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0', $odds->getMoneyline());

        $odds = $this->factory->fromMoneyline('-0');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0', $odds->getMoneyline());

        $odds = $this->factory->fromMoneyline('+0');
        $this->assertEquals('1.00', $odds->getDecimal());
        $this->assertEquals('0', $odds->getMoneyline());
    }

    public function testFromFractionalEdgeCases(): void
    {
        // Test fractional with very large numbers
        $odds = $this->factory->fromFractional(1000, 1000);
        $this->assertEquals('2.00', $odds->getDecimal());
        $this->assertEquals('1000/1000', $odds->getFractional());

        // Test fractional that results in precise decimal
        $odds = $this->factory->fromFractional(1, 4); // 1/4 + 1 = 1.25
        $this->assertEquals('1.25', $odds->getDecimal());
        $this->assertEquals('1/4', $odds->getFractional());
        $this->assertEquals(80, $odds->getProbability());
    }

    public function testFactoryMethodEquivalence(): void
    {
        // Test that different methods producing the same decimal give consistent results
        $decimalOdds = $this->factory->fromDecimal('2.50');
        $fractionalOdds = $this->factory->fromFractional(3, 2); // 3/2 + 1 = 2.5
        $moneylineOdds = $this->factory->fromMoneyline('+150');
        $fixedPrecisionOdds = $this->factory->fromFixedPrecision(250);

        // All should produce the same decimal value
        $this->assertEquals('2.50', $decimalOdds->getDecimal());
        $this->assertEquals('2.50', $fractionalOdds->getDecimal());
        $this->assertEquals('2.50', $moneylineOdds->getDecimal());
        $this->assertEquals('2.50', $fixedPrecisionOdds->getDecimal());

        // All should have the same probability
        $expectedProbability = 40; // 10000/250 = 40
        $this->assertEquals($expectedProbability, $decimalOdds->getProbability());
        $this->assertEquals($expectedProbability, $fractionalOdds->getProbability());
        $this->assertEquals($expectedProbability, $moneylineOdds->getProbability());
        $this->assertEquals($expectedProbability, $fixedPrecisionOdds->getProbability());
    }

    public function testDefaultConversionComplexFractional(): void
    {
        // Test default fractional conversion with tolerance
        $factory = new OddsFactory(); // No odds ladder

        $odds = $factory->fromDecimal('3.33');
        $this->assertEquals('3.33', $odds->getDecimal());
        // Should use continued fractions algorithm
        $this->assertNotEmpty($odds->getFractional());
    }

    public function testFractionalWithLargeNumbers(): void
    {
        // Test fractional odds with larger denominators
        $odds = $this->factory->fromFractional(1, 100);
        $this->assertEquals('1.01', $odds->getDecimal());
        $this->assertEquals('1/100', $odds->getFractional());

        $odds = $this->factory->fromFractional(999, 1);
        $this->assertEquals('1000.00', $odds->getDecimal());
        $this->assertEquals('999/1', $odds->getFractional());
    }

    public function testProbabilityCalculationAccuracy(): void
    {
        // Test probability calculations for various odds
        $odds = $this->factory->fromDecimal('1.25');
        $this->assertEquals(80, $odds->getProbability()); // 10000/125 = 80

        $odds = $this->factory->fromDecimal('4.00');
        $this->assertEquals(25, $odds->getProbability()); // 10000/400 = 25

        $odds = $this->factory->fromDecimal('20.00');
        $this->assertEquals(5, $odds->getProbability()); // 10000/2000 = 5

        $odds = $this->factory->fromDecimal('1.01');
        $this->assertEquals(99, $odds->getProbability()); // 10000/101 ≈ 99
    }

    public function testRoundTripConsistency(): void
    {
        // Test that converting from decimal to fixed precision and back maintains consistency
        $testValues = ['1.50', '2.00', '3.33', '10.00', '1.01'];

        foreach ($testValues as $decimal) {
            $odds1 = $this->factory->fromDecimal($decimal);
            $fixedPrecision = $odds1->getFixedPrecisionOdds();
            $odds2 = $this->factory->fromFixedPrecision($fixedPrecision);

            $this->assertEquals($odds1->getDecimal(), $odds2->getDecimal(), "Decimal consistency failed for $decimal");
            $this->assertEquals($odds1->getFractional(), $odds2->getFractional(), "Fractional consistency failed for $decimal");
            $this->assertEquals($odds1->getMoneyline(), $odds2->getMoneyline(), "Moneyline consistency failed for $decimal");
            $this->assertEquals($odds1->getProbability(), $odds2->getProbability(), "Probability consistency failed for $decimal");
        }
    }

    public function testLadderFallbackBehavior(): void
    {
        $ladderFactory = new OddsFactory(new OddsLadder());

        // Test values that should use fallback (above ladder range)
        $odds = $ladderFactory->fromDecimal('25.00');
        $this->assertEquals('24/1', $odds->getFractional()); // Should use fallback conversion

        $odds = $ladderFactory->fromDecimal('101.00');
        $this->assertEquals('100/1', $odds->getFractional()); // Should use fallback conversion
    }

    public function testMoneylineFormatting(): void
    {
        // Test moneyline formatting for whole numbers
        $odds = $this->factory->fromDecimal('3.00');
        $this->assertEquals('+200', $odds->getMoneyline()); // Should not have decimals

        $odds = $this->factory->fromDecimal('1.50');
        $this->assertEquals('-200', $odds->getMoneyline()); // Should not have decimals
    }

    public function testDefaultFractionalConversionEdgeCases(): void
    {
        $factory = new OddsFactory(); // No odds ladder

        // Test continued fractions algorithm edge cases
        $odds = $factory->fromDecimal('1.33');
        $this->assertEquals('33/100', $odds->getFractional());

        $odds = $factory->fromDecimal('1.67');
        $this->assertEquals('67/100', $odds->getFractional());

        $odds = $factory->fromDecimal('2.33');
        $this->assertEquals('133/100', $odds->getFractional());
    }

    public function testDecimalPrecisionRounding(): void
    {
        // Test various rounding scenarios
        $odds = $this->factory->fromDecimal('1.234');
        $this->assertEquals('1.23', $odds->getDecimal());

        $odds = $this->factory->fromDecimal('1.235');
        $this->assertEquals('1.24', $odds->getDecimal());

        $odds = $this->factory->fromDecimal('1.999');
        $this->assertEquals('2.00', $odds->getDecimal());

        $odds = $this->factory->fromDecimal('1.001');
        $this->assertEquals('1.00', $odds->getDecimal());
    }

    public function testMoneylineEdgeCases(): void
    {
        // Test edge cases around the 2.00 threshold
        $odds = $this->factory->fromDecimal('1.99');
        $this->assertStringStartsWith('-', $odds->getMoneyline());

        $odds = $this->factory->fromDecimal('2.01');
        $this->assertStringStartsWith('+', $odds->getMoneyline());

        // Test very small and very large moneylines
        $odds = $this->factory->fromMoneyline('-99999');
        $this->assertEquals('1.00', $odds->getDecimal());

        $odds = $this->factory->fromMoneyline('+99999');
        $this->assertEquals('1000.99', $odds->getDecimal());
    }

    public function testNegativeMoneylineFormatting(): void
    {
        // Test negative moneyline formatting with decimals to cover bcRound negative branch
        $odds = $this->factory->fromDecimal('1.33');
        $moneyline = $odds->getMoneyline();
        $this->assertStringStartsWith('-', $moneyline);

        // Test specific case that should produce negative moneyline with decimals
        $odds = $this->factory->fromDecimal('1.25');
        $this->assertEquals('-400', $odds->getMoneyline()); // Should be whole number

        // Test case that produces negative decimal moneyline
        $odds = $this->factory->fromDecimal('1.03');
        $moneyline = $odds->getMoneyline();
        $this->assertStringStartsWith('-', $moneyline);
        $this->assertStringContainsString('.', $moneyline); // Should contain decimal
    }

    public function testMoneylineDecimalFormatting(): void
    {
        // Test moneyline formatting edge cases to cover formatMoneyline branches

        // Test positive moneyline with decimal (should have .00 or proper decimals)
        $odds = $this->factory->fromMoneyline('100.5');
        $this->assertEquals('+100.50', $odds->getMoneyline());

        // Test negative moneyline with single decimal place (should add trailing zero)
        $odds = $this->factory->fromMoneyline('-100.5');
        $this->assertEquals('-100.50', $odds->getMoneyline());

        // Test moneyline that results in exact decimal (no fractional part)
        $odds = $this->factory->fromMoneyline('200');
        $this->assertEquals('+200', $odds->getMoneyline()); // Should not have .00

        // Test zero moneyline formatting
        $odds = $this->factory->fromMoneyline('0.0');
        $this->assertEquals('0', $odds->getMoneyline());
    }

    public function testEdgeCaseRounding(): void
    {
        // Test cases that should trigger different branches in bcRound and formatMoneyline

        // Test very precise decimal that needs specific rounding
        $odds = $this->factory->fromDecimal('1.005');
        $this->assertEquals('1.01', $odds->getDecimal()); // Should round up

        // Test decimal that rounds to whole moneyline but with special formatting
        $odds = $this->factory->fromDecimal('1.0099');
        $this->assertEquals('1.01', $odds->getDecimal());

        // Test negative moneyline that should trigger specific rounding paths
        $odds = $this->factory->fromMoneyline('-150.555');
        $moneyline = $odds->getMoneyline();
        $this->assertStringStartsWith('-', $moneyline);

        // Test edge case where moneyline calculation might produce specific rounding scenarios
        $odds = $this->factory->fromDecimal('1.004');
        $this->assertEquals('1.00', $odds->getDecimal()); // Should round down
    }
}
