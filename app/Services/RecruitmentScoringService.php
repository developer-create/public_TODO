<?php

namespace App\Services;

use App\Models\Candidate;

class RecruitmentScoringService
{
    public function criteria(): array
    {
        return config('recruitment_scoring.criteria', []);
    }

    public function scoreFields(): array
    {
        return array_keys($this->criteria());
    }

    public function calculateTotalScore(array $scores): float
    {
        $total = 0;

        foreach ($this->criteria() as $field => $meta) {
            $total += (float) ($scores[$field] ?? 0);
        }

        return round(min($total, config('recruitment_scoring.total_points', 100)), 2);
    }

    public function getRecommendation(float $totalScore): string
    {
        foreach (config('recruitment_scoring.recommendations', []) as $band) {
            if ($totalScore >= $band['min'] && $totalScore <= $band['max']) {
                return $band['label'];
            }
        }

        return 'Reject';
    }

    public function getRecommendationMeta(?string $recommendation): array
    {
        foreach (config('recruitment_scoring.recommendations', []) as $band) {
            if ($band['label'] === $recommendation) {
                return $band;
            }
        }

        return ['label' => $recommendation ?? 'Not Evaluated', 'class' => 'default'];
    }

    public function validateScores(array $input): array
    {
        $validated = [];

        foreach ($this->criteria() as $field => $meta) {
            $value = (int) ($input[$field] ?? 0);
            $validated[$field] = max(0, min($value, (int) $meta['max']));
        }

        return $validated;
    }

    public function syncCandidateSummary(Candidate $candidate, float $totalScore, string $recommendation): void
    {
        $candidate->update([
            'total_score' => $totalScore,
            'recommendation' => $recommendation,
            'last_evaluated_at' => now(),
        ]);
    }
}
