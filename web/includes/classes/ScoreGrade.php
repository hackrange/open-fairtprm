<?php
/**
 * ScoreGrade: the letter grade of a 0-100 security score, from the bands set under Admin > the scanner's settings.
 * Every page that shows a combined, average or custom score uses it, so one score has one grade everywhere.
 * A provider's own score keeps its own scale: SRSService::calculateGrade() and ShodanService::calculateGrade().
 */
class ScoreGrade
{
    private static ?array $bands = null;

    /** Lowest score of each grade: ['A' => 90, 'B' => ..., 'C' => ..., 'D' => ...]. Anything below D is an F. */
    public static function bands(): array
    {
        if (self::$bands === null) {
            $c = (new ShodanService())->getScoringConfig();
            self::$bands = ['A' => (int)$c['grade_a_min'], 'B' => (int)$c['grade_b_min'],
                            'C' => (int)$c['grade_c_min'], 'D' => (int)$c['grade_d_min']];
        }
        return self::$bands;
    }

    /** The grade of a 0-100 score, null when there is no score. */
    public static function forPercent(int|float|null $score): ?string
    {
        if ($score === null) return null;
        foreach (self::bands() as $grade => $min) {
            if ($score >= $min) return $grade;
        }
        return 'F';
    }
}
