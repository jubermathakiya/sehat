<?php

namespace App\Support;

use App\Models\Tenant\Medicine;

class MedicineNameMatcher
{
    /**
     * @return array{medicine: ?Medicine, confidence: int, create: bool}
     */
    public function match(string $name): array
    {
        $normalized = Medicine::normalizeName($name);
        if ($normalized === '') {
            return ['medicine' => null, 'confidence' => 0, 'create' => true];
        }

        $exact = Medicine::query()->where('normalized_name', $normalized)->first();
        if ($exact) {
            return ['medicine' => $exact, 'confidence' => 100, 'create' => false];
        }

        $candidates = Medicine::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'normalized_name']);

        $best = null;
        $bestScore = 0;

        foreach ($candidates as $candidate) {
            $score = $this->similarity($normalized, (string) $candidate->normalized_name);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        if ($best && $bestScore >= 85) {
            return ['medicine' => $best, 'confidence' => $bestScore, 'create' => false];
        }

        if ($best && $bestScore >= 70) {
            return ['medicine' => $best, 'confidence' => $bestScore, 'create' => false];
        }

        return ['medicine' => null, 'confidence' => $bestScore, 'create' => true];
    }

    public function similarity(string $a, string $b): int
    {
        if ($a === '' || $b === '') {
            return 0;
        }

        similar_text($a, $b, $percent);

        return (int) round($percent);
    }
}
