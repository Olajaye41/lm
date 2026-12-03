<?php

namespace App\Learning;

final class GuestAssessmentGrader
{
    /**
     * Grade an anonymous attempt without storing answers or progress.
     *
     * @param array<int, array<string, mixed>> $questions
     * @param array<int|string, mixed> $answers
     * @return array{status:string,score_percent:float,correct:int,total:int,passed:bool}
     */
    public static function grade(array $questions, array $answers, float $passingGrade): array
    {
        $correct = 0;
        foreach ($questions as $index => $question) {
            if (array_key_exists($index, $answers)
                && (int)$answers[$index] === (int)($question['a'] ?? -1)) {
                $correct++;
            }
        }

        $total = count($questions);
        $score = $total > 0 ? round(($correct / $total) * 100, 2) : 0.0;

        return [
            'status' => 'success',
            'score_percent' => $score,
            'correct' => $correct,
            'total' => $total,
            'passed' => $score >= $passingGrade,
        ];
    }
}
