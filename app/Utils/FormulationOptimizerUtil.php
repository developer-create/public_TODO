<?php

namespace App\Utils;

/**
 * Constraint-based feed formulation optimizer (MVP).
 * Minimizes cost subject to inclusion bounds, total = 100%, and nutrient min/max.
 */
class FormulationOptimizerUtil
{
    /**
     * @param  array<int, array{id:int, price:float, min:float, max:float, nutrients:array<int,float>}>  $ingredients
     * @param  array<int, array{nutrient_id:int, min:?float, max:?float}>  $constraints
     * @return array{success:bool, inclusions:array<int,float>, nutrients:array<int,float>, cost:float, message:string}
     */
    public function formulate(array $ingredients, array $constraints): array
    {
        if (empty($ingredients)) {
            return $this->fail('No ingredients selected for formulation.');
        }

        $n = count($ingredients);
        $inclusions = [];
        foreach ($ingredients as $ing) {
            $inclusions[$ing['id']] = (float) ($ing['min'] ?? 0);
        }

        $total_min = array_sum($inclusions);
        if ($total_min > 100.0001) {
            return $this->fail('Minimum inclusion levels exceed 100%.');
        }

        $remaining = 100 - $total_min;
        $max_caps = [];
        foreach ($ingredients as $ing) {
            $max_caps[$ing['id']] = (float) ($ing['max'] ?? 100) - $inclusions[$ing['id']];
        }

        // Greedy fill by lowest price per unit of inclusion capacity
        usort($ingredients, function ($a, $b) {
            return ($a['price'] ?? 0) <=> ($b['price'] ?? 0);
        });

        foreach ($ingredients as $ing) {
            $id = $ing['id'];
            $add = min($remaining, max(0, $max_caps[$id]));
            if ($add > 0) {
                $inclusions[$id] += $add;
                $remaining -= $add;
                $max_caps[$id] -= $add;
            }
            if ($remaining <= 0.0001) {
                break;
            }
        }

        if ($remaining > 0.05) {
            return $this->fail('Infeasible: cannot reach 100% total inclusion within ingredient limits.');
        }

        // Refine to satisfy nutrient constraints (iterative adjustment)
        $max_iterations = 500;
        for ($iter = 0; $iter < $max_iterations; $iter++) {
            $nutrients = $this->computeNutrients($ingredients, $inclusions);
            $violations = $this->findViolations($constraints, $nutrients);
            if (empty($violations)) {
                $cost = $this->computeCost($ingredients, $inclusions);

                return [
                    'success' => true,
                    'inclusions' => $inclusions,
                    'nutrients' => $nutrients,
                    'cost' => $cost,
                    'message' => 'Formulation completed successfully.',
                ];
            }

            $adjusted = $this->adjustForViolation($ingredients, $inclusions, $violations[0]);
            if (! $adjusted) {
                break;
            }
        }

        $nutrients = $this->computeNutrients($ingredients, $inclusions);
        $violations = $this->findViolations($constraints, $nutrients);
        if (! empty($violations)) {
            $v = $violations[0];

            return $this->fail(
                'Infeasible or could not satisfy nutrient constraints. '
                .'Nutrient #'.$v['nutrient_id'].' is '.$v['type'].' (value: '.round($v['value'], 4).').'
            );
        }

        return [
            'success' => true,
            'inclusions' => $inclusions,
            'nutrients' => $nutrients,
            'cost' => $this->computeCost($ingredients, $inclusions),
            'message' => 'Formulation completed with approximate optimization.',
        ];
    }

    /**
     * @param  array<int, array{id:int, price:float, min:float, max:float, nutrients:array<int,float>}>  $ingredients
     * @param  array<int, float>  $inclusions
     */
    public function calculate(array $ingredients, array $inclusions): array
    {
        $total = array_sum($inclusions);
        $nutrients = $this->computeNutrients($ingredients, $inclusions);

        return [
            'total_inclusion' => $total,
            'nutrients' => $nutrients,
            'cost' => $this->computeCost($ingredients, $inclusions),
        ];
    }

    /**
     * @param  array<int, array{nutrient_id:int, min:?float, max:?float}>  $constraints
     * @param  array<int, float>  $nutrients
     * @return array<int, array{type:string, nutrient_id:int, value:float}>
     */
    public function validateConstraints(array $constraints, array $nutrients): array
    {
        return $this->findViolations($constraints, $nutrients);
    }

    private function computeNutrients(array $ingredients, array $inclusions): array
    {
        $totals = [];
        foreach ($ingredients as $ing) {
            $pct = ($inclusions[$ing['id']] ?? 0) / 100;
            foreach ($ing['nutrients'] ?? [] as $nid => $val) {
                $totals[$nid] = ($totals[$nid] ?? 0) + $pct * (float) $val;
            }
        }

        return $totals;
    }

    private function computeCost(array $ingredients, array $inclusions): float
    {
        $cost = 0;
        foreach ($ingredients as $ing) {
            $pct = ($inclusions[$ing['id']] ?? 0) / 100;
            $cost += $pct * (float) ($ing['price'] ?? 0);
        }

        return round($cost, 4);
    }

    private function findViolations(array $constraints, array $nutrients): array
    {
        $violations = [];
        foreach ($constraints as $c) {
            $nid = (int) $c['nutrient_id'];
            $val = $nutrients[$nid] ?? 0;
            if (isset($c['min']) && $c['min'] !== null && $c['min'] !== '' && $val < (float) $c['min'] - 0.0001) {
                $violations[] = ['type' => 'below minimum', 'nutrient_id' => $nid, 'value' => $val, 'limit' => (float) $c['min']];
            }
            if (isset($c['max']) && $c['max'] !== null && $c['max'] !== '' && $val > (float) $c['max'] + 0.0001) {
                $violations[] = ['type' => 'above maximum', 'nutrient_id' => $nid, 'value' => $val, 'limit' => (float) $c['max']];
            }
        }

        return $violations;
    }

    private function adjustForViolation(array $ingredients, array &$inclusions, array $violation): bool
    {
        $step = 0.25;
        $nid = $violation['nutrient_id'];

        if ($violation['type'] === 'below minimum') {
            $donors = $this->sortedByNutrientDensity($ingredients, $nid, false);
            $receivers = $this->sortedByNutrientDensity($ingredients, $nid, true);
        } else {
            $donors = $this->sortedByNutrientDensity($ingredients, $nid, true);
            $receivers = $this->sortedByNutrientDensity($ingredients, $nid, false);
        }

        foreach ($receivers as $recv) {
            foreach ($donors as $donor) {
                if ($recv['id'] === $donor['id']) {
                    continue;
                }
                $can_take = min(
                    $step,
                    ($recv['max'] ?? 100) - $inclusions[$recv['id']],
                    $inclusions[$donor['id']] - ($donor['min'] ?? 0)
                );
                if ($can_take <= 0.0001) {
                    continue;
                }
                $inclusions[$recv['id']] += $can_take;
                $inclusions[$donor['id']] -= $can_take;

                return true;
            }
        }

        return false;
    }

    private function sortedByNutrientDensity(array $ingredients, int $nutrient_id, bool $desc): array
    {
        $copy = $ingredients;
        usort($copy, function ($a, $b) use ($nutrient_id, $desc) {
            $va = (float) ($a['nutrients'][$nutrient_id] ?? 0);
            $vb = (float) ($b['nutrients'][$nutrient_id] ?? 0);

            return $desc ? ($vb <=> $va) : ($va <=> $vb);
        });

        return $copy;
    }

    private function fail(string $message): array
    {
        return [
            'success' => false,
            'inclusions' => [],
            'nutrients' => [],
            'cost' => 0,
            'message' => $message,
        ];
    }
}
