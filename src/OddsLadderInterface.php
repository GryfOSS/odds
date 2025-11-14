<?php

declare(strict_types=1);

namespace GryfOSS\Odds;

/**
 * Interface for odds ladder implementations.
 */
interface OddsLadderInterface
{
    /**
     * Convert fixed precision integer odds to fractional using odds ladder.
     *
     * @param int $fixedPrecisionInt The normalized integer value (decimal * 100)
     */
    public function decimalToFractional(int $fixedPrecisionInt): string;
}
