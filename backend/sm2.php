<?php
/**
 * SM-2 間隔重複演算法
 * @param int $quality 回想評分：0=忘記, 3=困難, 4=良好, 5=簡單
 */
function calculate_sm2(float $easeFactor, int $intervalDays, int $repetitions, int $quality): array {
    $quality = max(0, min(5, $quality));

    if ($quality < 3) {
        $repetitions = 0;
        $intervalDays = 1;
    } else {
        if ($repetitions === 0) {
            $intervalDays = 1;
        } elseif ($repetitions === 1) {
            $intervalDays = 6;
        } else {
            $intervalDays = (int) round($intervalDays * $easeFactor);
        }
        $repetitions++;
    }

    $newEase = $easeFactor + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02));
    $newEase = max(1.30, round($newEase, 2));

    $nextReview = (new DateTimeImmutable('now'))
        ->modify("+{$intervalDays} days")
        ->format('Y-m-d H:i:s');

    return [
        'ease_factor' => $newEase,
        'interval_days' => $intervalDays,
        'repetitions' => $repetitions,
        'next_review_at' => $nextReview,
    ];
}
