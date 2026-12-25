<?php
/**
 * FairRandom: repeatable random draws for the loss simulation. Each stream is named (seed, cause, draw number), so a
 * draw comes out the same in any order, on any worker and in a later replay.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 */
final class FairRandom
{
    /** Part of the identity of every run: change it when a sampler changes. */
    public const VERSION = 'xoshiro256ss-sha256/1';

    private \Random\Randomizer $r;
    private ?float $spare = null;

    public function __construct(int $seed, string $stream, int $draw)
    {
        $this->r = new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar(hash('sha256', "$seed|$stream|$draw", true)));
    }

    /** A number between 0 and 1, never either of them. */
    public function uniform(): float
    {
        return $this->r->getFloat(0.0, 1.0, \Random\IntervalBoundary::OpenOpen);
    }

    public function normal(): float
    {
        if ($this->spare !== null) { $v = $this->spare; $this->spare = null; return $v; }
        $m = sqrt(-2.0 * log($this->uniform())); $a = 2.0 * M_PI * $this->uniform();
        $this->spare = $m * sin($a);
        return $m * cos($a);
    }

    /** Gamma with a shape and a RATE (events per scale unit), after Marsaglia and Tsang. */
    public function gamma(float $shape, float $rate): float
    {
        if ($shape < 1.0) return $this->gamma($shape + 1.0, $rate) * $this->uniform() ** (1.0 / $shape);
        $d = $shape - 1.0 / 3.0; $c = 1.0 / sqrt(9.0 * $d);
        while (true) {
            do { $x = $this->normal(); $v = 1.0 + $c * $x; } while ($v <= 0.0);
            $v = $v ** 3;
            if (log($this->uniform()) < 0.5 * $x * $x + $d - $d * $v + $d * log($v)) return $d * $v / $rate;
        }
    }

    public function beta(float $a, float $b): float
    {
        $x = $this->gamma($a, 1.0); $y = $this->gamma($b, 1.0);
        return $x + $y > 0.0 ? $x / ($x + $y) : 0.0;
    }

    /** Number of events with this mean. Large means are split, so that no step runs out of precision. */
    public function poisson(float $mean): int
    {
        $n = 0;
        while ($mean > 30.0) { // the time of the m-th event is a gamma draw (Ahrens and Dieter)
            $m = (int)floor(0.875 * $mean); $t = $this->gamma((float)$m, 1.0);
            if ($t > $mean) return $n + $this->binomial($m - 1, $mean / $t);
            $n += $m; $mean -= $t;
        }
        $limit = exp(-$mean); $p = $this->uniform();
        while ($p > $limit) { $n++; $p *= $this->uniform(); }
        return $n;
    }

    public function binomial(int $n, float $p): int
    {
        $k = 0;
        for ($i = 0; $i < $n; $i++) if ($this->uniform() < $p) $k++;
        return $k;
    }
}
