<?php

namespace App\Support;

/** One metric's counts per day or month, ready to draw as columns under a round-numbered axis. */
class TrendChart
{
    public readonly int $total;

    public readonly int $axisMax;

    /** Label of the best day or month (the most recent one on a tie), null when nothing happened. */
    public readonly ?string $bestLabel;

    public readonly int $best;

    /**
     * @param  list<int>  $values
     * @param  list<string>  $labels  one per value, e.g. "Dec 21"
     */
    public function __construct(public readonly array $values, public readonly array $labels)
    {
        $this->total = array_sum($values);
        $this->best = $values === [] ? 0 : max($values);
        $this->bestLabel = $this->best > 0 ? $labels[max(array_keys($values, $this->best, true))] : null;
        $this->axisMax = self::roundUp($this->best);
    }

    /** Next 2, 4, 6, 8 or 10 × a power of ten, so the halfway gridline is a whole number too. */
    private static function roundUp(int $value): int
    {
        for ($power = 1; ; $power *= 10) {
            foreach ([2, 4, 6, 8, 10] as $step) {
                if ($step * $power >= $value) {
                    return $step * $power;
                }
            }
        }
    }
}
