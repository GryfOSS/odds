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

    public function testEqualsMethodBasic(): void
    {
        // Test basic equality cases
        $odds1 = new Odds(200, '2.00', '1/1', '+100');
        $odds2 = new Odds(200, '2.00', '1/1', '+100');
        $odds3 = new Odds(150, '1.50', '1/2', '-200');

        // Same odds should be equal
        $this->assertTrue($odds1->equals($odds2));
        $this->assertTrue($odds2->equals($odds1));

        // Different odds should not be equal
        $this->assertFalse($odds1->equals($odds3));
        $this->assertFalse($odds3->equals($odds1));
    }

    public function testEqualsMethodWithDifferentFormats(): void
    {
        // Test that equals only compares fixed precision odds, not string representations
        $odds1 = new Odds(200, '2.00', '1/1', '+100');
        $odds2 = new Odds(200, '2.0', '2/2', '100'); // Different formats but same fixed precision

        $this->assertTrue($odds1->equals($odds2));
    }

    public function testEqualsMethodIdentity(): void
    {
        // Test that an odds object equals itself
        $odds = new Odds(250, '2.50', '3/2', '+150');
        $this->assertTrue($odds->equals($odds));
    }

    public function testEqualsMethodEdgeCases(): void
    {
        // Test edge cases for equals
        $odds1 = new Odds(100, '1.00', '0/1', '0'); // Minimum odds
        $odds2 = new Odds(100, '1.00', '0/1', '0');
        $odds3 = new Odds(101, '1.01', '1/100', '-10000'); // Very close but different

        $this->assertTrue($odds1->equals($odds2));
        $this->assertFalse($odds1->equals($odds3));
        $this->assertFalse($odds3->equals($odds1));

        // Test with very high odds
        $odds4 = new Odds(10000, '100.00', '99/1', '+9900');
        $odds5 = new Odds(10000, '100.00', '99/1', '+9900');
        $odds6 = new Odds(9999, '99.99', '9899/100', '+9899');

        $this->assertTrue($odds4->equals($odds5));
        $this->assertFalse($odds4->equals($odds6));
    }

    public function testCompareMethodBasic(): void
    {
        // Test basic comparison cases
        $odds1 = new Odds(150, '1.50', '1/2', '-200');    // Lower odds (higher probability)
        $odds2 = new Odds(200, '2.00', '1/1', '+100');    // Medium odds
        $odds3 = new Odds(400, '4.00', '3/1', '+300');    // Higher odds (lower probability)

        // Test less than
        $this->assertLessThan(0, $odds1->compare($odds2));
        $this->assertLessThan(0, $odds1->compare($odds3));
        $this->assertLessThan(0, $odds2->compare($odds3));

        // Test greater than
        $this->assertGreaterThan(0, $odds2->compare($odds1));
        $this->assertGreaterThan(0, $odds3->compare($odds1));
        $this->assertGreaterThan(0, $odds3->compare($odds2));

        // Test specific return values
        $this->assertEquals(-1, $odds1->compare($odds2));
        $this->assertEquals(1, $odds2->compare($odds1));
    }

    public function testCompareMethodEqual(): void
    {
        // Test comparison of equal odds
        $odds1 = new Odds(200, '2.00', '1/1', '+100');
        $odds2 = new Odds(200, '2.0', '2/2', '100'); // Different formats but same fixed precision

        $this->assertEquals(0, $odds1->compare($odds2));
        $this->assertEquals(0, $odds2->compare($odds1));
    }

    public function testCompareMethodIdentity(): void
    {
        // Test that an odds object compares equal to itself
        $odds = new Odds(300, '3.00', '2/1', '+200');
        $this->assertEquals(0, $odds->compare($odds));
    }

    public function testCompareMethodEdgeCases(): void
    {
        // Test edge cases for comparison
        $minOdds = new Odds(100, '1.00', '0/1', '0');      // Minimum possible odds
        $almostMin = new Odds(101, '1.01', '1/100', '-10000');
        $maxOdds = new Odds(10000, '100.00', '99/1', '+9900'); // Very high odds

        // Min vs almost min
        $this->assertLessThan(0, $minOdds->compare($almostMin));
        $this->assertGreaterThan(0, $almostMin->compare($minOdds));

        // Min vs max
        $this->assertLessThan(0, $minOdds->compare($maxOdds));
        $this->assertGreaterThan(0, $maxOdds->compare($minOdds));

        // Test with consecutive values
        $odds1 = new Odds(199, '1.99', '99/100', '-100.10');
        $odds2 = new Odds(200, '2.00', '1/1', '+100');
        $odds3 = new Odds(201, '2.01', '101/100', '+101');

        $this->assertLessThan(0, $odds1->compare($odds2));
        $this->assertLessThan(0, $odds2->compare($odds3));
        $this->assertLessThan(0, $odds1->compare($odds3));
    }

    public function testCompareMethodReturnsCorrectInteger(): void
    {
        // Test that compare returns correct integer values (-1, 0, 1)
        $odds1 = new Odds(150, '1.50', '1/2', '-200');
        $odds2 = new Odds(200, '2.00', '1/1', '+100');
        $odds3 = new Odds(200, '2.00', '1/1', '+100');

        $result1 = $odds1->compare($odds2);
        $result2 = $odds2->compare($odds1);
        $result3 = $odds2->compare($odds3);

        $this->assertIsInt($result1);
        $this->assertIsInt($result2);
        $this->assertIsInt($result3);

        $this->assertEquals(-1, $result1);
        $this->assertEquals(1, $result2);
        $this->assertEquals(0, $result3);
    }

    public function testFunctionalComparisonScenarios(): void
    {
        // Functional tests: real-world comparison scenarios

        // Scenario 1: Comparing favorites vs underdogs
        $favorite = new Odds(150, '1.50', '1/2', '-200');     // Strong favorite
        $underdog = new Odds(500, '5.00', '4/1', '+400');     // Long shot

        $this->assertLessThan(0, $favorite->compare($underdog));
        $this->assertGreaterThan(0, $underdog->compare($favorite));
        $this->assertFalse($favorite->equals($underdog));

        // Scenario 2: Close odds comparison
        $odds1 = new Odds(195, '1.95', '19/20', '-105.26');
        $odds2 = new Odds(205, '2.05', '21/20', '+105');

        $this->assertLessThan(0, $odds1->compare($odds2));
        $this->assertFalse($odds1->equals($odds2));

        // Scenario 3: Even money comparisons
        $evenMoney1 = new Odds(200, '2.00', '1/1', '+100');
        $evenMoney2 = new Odds(200, '2.00', '1/1', '+100');

        $this->assertEquals(0, $evenMoney1->compare($evenMoney2));
        $this->assertTrue($evenMoney1->equals($evenMoney2));
    }

    public function testCompareAndEqualsBehaviorConsistency(): void
    {
        // Test that compare and equals methods are consistent
        $odds1 = new Odds(175, '1.75', '3/4', '-133.33');
        $odds2 = new Odds(175, '1.75', '3/4', '-133.33');
        $odds3 = new Odds(225, '2.25', '5/4', '+125');

        // If equals returns true, compare should return 0
        $this->assertTrue($odds1->equals($odds2));
        $this->assertEquals(0, $odds1->compare($odds2));

        // If equals returns false, compare should not return 0
        $this->assertFalse($odds1->equals($odds3));
        $this->assertNotEquals(0, $odds1->compare($odds3));
        $this->assertFalse($odds2->equals($odds3));
        $this->assertNotEquals(0, $odds2->compare($odds3));
    }

    public function testSortingWithCompareMethod(): void
    {
        // Functional test: sorting odds using compare method
        $odds = [
            new Odds(400, '4.00', '3/1', '+300'),    // Highest odds
            new Odds(150, '1.50', '1/2', '-200'),    // Lowest odds
            new Odds(200, '2.00', '1/1', '+100'),    // Medium odds
            new Odds(300, '3.00', '2/1', '+200'),    // High odds
        ];

        // Sort using compare method
        usort($odds, fn($a, $b) => $a->compare($b));

        // Verify sorted order (ascending fixed precision odds)
        $this->assertEquals(150, $odds[0]->getFixedPrecisionOdds());
        $this->assertEquals(200, $odds[1]->getFixedPrecisionOdds());
        $this->assertEquals(300, $odds[2]->getFixedPrecisionOdds());
        $this->assertEquals(400, $odds[3]->getFixedPrecisionOdds());

        // Verify string representations
        $this->assertEquals('1.50', $odds[0]->getDecimal());
        $this->assertEquals('2.00', $odds[1]->getDecimal());
        $this->assertEquals('3.00', $odds[2]->getDecimal());
        $this->assertEquals('4.00', $odds[3]->getDecimal());
    }

    public function testDeduplicationWithEqualsMethod(): void
    {
        // Functional test: deduplicating odds using equals method
        $allOdds = [
            new Odds(200, '2.00', '1/1', '+100'),
            new Odds(150, '1.50', '1/2', '-200'),
            new Odds(200, '2.00', '1/1', '+100'), // Duplicate
            new Odds(300, '3.00', '2/1', '+200'),
            new Odds(150, '1.50', '1/2', '-200'), // Duplicate
        ];

        // Remove duplicates using equals method
        $uniqueOdds = [];
        foreach ($allOdds as $odds) {
            $isDuplicate = false;
            foreach ($uniqueOdds as $existingOdds) {
                if ($odds->equals($existingOdds)) {
                    $isDuplicate = true;
                    break;
                }
            }
            if (!$isDuplicate) {
                $uniqueOdds[] = $odds;
            }
        }

        // Should have 3 unique odds
        $this->assertCount(3, $uniqueOdds);

        // Verify the unique values
        $fixedPrecisionValues = array_map(fn($odds) => $odds->getFixedPrecisionOdds(), $uniqueOdds);
        sort($fixedPrecisionValues);
        $this->assertEquals([150, 200, 300], $fixedPrecisionValues);
    }
}
