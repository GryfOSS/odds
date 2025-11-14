<?php

declare(strict_types=1);

namespace GryfOSS\Odds;

use GryfOSS\Odds\Exception\InvalidPriceException;

/**
 * Immutable class representing odds in all supported formats.
 */
final class Odds
{
    private const DECIMAL_PRECISION = 2;
    private const SCALE_FACTOR = 100; // For 2 decimal places

    private readonly int $fixedPrecisionOdds;
    private readonly string $decimal;
    private readonly string $fractional;
    private readonly string $moneyline;
    private readonly int $probability;

    /**
     * @param string $decimal The decimal odds value as string (e.g., "2.50")
     * @param string $fractional The fractional odds value (e.g., "1/2")
     * @param string $moneyline The moneyline odds value (e.g., "+100" or "-150")
     */
    public function __construct(int $fixedPrecisionOdds, string $decimal, string $fractional, string $moneyline)
    {
        if ($fixedPrecisionOdds < self::SCALE_FACTOR) {
            throw new InvalidPriceException(sprintf('Invalid fixed precision value provided: %d. Min value: %d (representing 1.00)', $fixedPrecisionOdds, self::SCALE_FACTOR));
        }

        // Validate decimal format
        if (!is_numeric($decimal) || bccomp($decimal, '1.0', self::DECIMAL_PRECISION) < 0) {
            throw new InvalidPriceException(sprintf('Invalid decimal value provided: %s. Min value: 1.0', $decimal));
        }

        $this->fixedPrecisionOdds = $fixedPrecisionOdds;
        $this->decimal = $decimal;
        $this->fractional = $fractional;
        $this->moneyline = $moneyline;
        $this->probability = (int) round(10000 / $fixedPrecisionOdds);
    }

    /**
     * Get the fixed precision integer odds value.
     *
     * E.g., for decimal 2.50, this returns 250.
     */
    public function getFixedPrecisionOdds(): int
    {
        return $this->fixedPrecisionOdds;
    }

    /**
     * Get the decimal odds value.
     */
    public function getDecimal(): string
    {
        return $this->decimal;
    }

    /**
     * Get the fractional odds value.
     */
    public function getFractional(): string
    {
        return $this->fractional;
    }

    /**
     * Get the moneyline odds value.
     */
    public function getMoneyline(): string
    {
        return $this->moneyline;
    }

    /**
     * Get the calculated probability.
     */
    public function getProbability(): int
    {
        return $this->probability;
    }

    public function compare(Odds $other): int {
        return $this->fixedPrecisionOdds <=> $other->fixedPrecisionOdds;
    }

    public function equals(Odds $other): bool {
        return $this->fixedPrecisionOdds === $other->fixedPrecisionOdds;
    }
}
