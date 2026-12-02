<?php
declare(strict_types=1);

final class TestRegistry
{
    public const FEATURES = [
        'auth',
        'nav',
        'products',
        'categories',
        'vendors',
        'users',
        'orders',
        'payouts',
        'wallet',
    ];

    public const MIN_PER_FEATURE_TIER1 = 5;
    public const MIN_PER_FEATURE_TIER2 = 5;
    public const MIN_TIER3_TOTAL = 12;
    public const MIN_TIER4_TOTAL = 6;

    /** @var array<string, array{id:string, tier:int, feature:string, title:string, requirements:string[], fn:callable}> */
    private array $tests = [];

    /**
     * @param string[] $requirements
     */
    public function register(string $id, int $tier, string $feature, string $title, array $requirements, callable $fn): void
    {
        if ($id === '') {
            throw new \InvalidArgumentException('Test ID cannot be empty.');
        }
        if (isset($this->tests[$id])) {
            throw new \InvalidArgumentException("Duplicate test ID registered: {$id}");
        }
        if ($tier < 1 || $tier > 4) {
            throw new \InvalidArgumentException("Invalid tier {$tier} for test {$id}; must be 1..4.");
        }
        $allowedFeatures = $tier <= 2
            ? self::FEATURES
            : array_merge(self::FEATURES, ['cross', 'scenario']);
        if (!in_array($feature, $allowedFeatures, true)) {
            throw new \InvalidArgumentException("Invalid feature '{$feature}' for tier {$tier} test {$id}.");
        }
        if (trim($title) === '') {
            throw new \InvalidArgumentException("Test title cannot be empty for {$id}.");
        }

        $this->tests[$id] = [
            'id' => $id,
            'tier' => $tier,
            'feature' => $feature,
            'title' => $title,
            'requirements' => $requirements,
            'fn' => $fn,
        ];
    }

    /**
     * @return array<int, array{id:string, tier:int, feature:string, title:string, requirements:string[], fn:callable}>
     */
    public function all(): array
    {
        return array_values($this->tests);
    }

    /**
     * @return array<int, array{id:string, tier:int, feature:string, title:string, requirements:string[], fn:callable}>
     */
    public function filter(?int $tier = null, ?string $feature = null, ?string $substr = null): array
    {
        $out = [];
        foreach ($this->tests as $test) {
            if ($tier !== null && $test['tier'] !== $tier) {
                continue;
            }
            if ($feature !== null && $test['feature'] !== $feature) {
                continue;
            }
            if ($substr !== null && $substr !== '') {
                $hay = $test['id'] . ' ' . $test['title'] . ' ' . $test['feature'];
                if (stripos($hay, $substr) === false) {
                    continue;
                }
            }
            $out[] = $test;
        }
        return $out;
    }

    /**
     * @return array{by_tier_feature: array<int, array<string, int>>, by_tier: array<int, int>, total: int}
     */
    public function counts(): array
    {
        $byTierFeature = [];
        $byTier = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        foreach ([1, 2, 3, 4] as $t) {
            foreach (self::FEATURES as $f) {
                $byTierFeature[$t][$f] = 0;
            }
        }
        foreach ($this->tests as $test) {
            $t = $test['tier'];
            $f = $test['feature'];
            $byTier[$t] = ($byTier[$t] ?? 0) + 1;
            $byTierFeature[$t][$f] = ($byTierFeature[$t][$f] ?? 0) + 1;
        }
        return [
            'by_tier_feature' => $byTierFeature,
            'by_tier' => $byTier,
            'total' => count($this->tests),
        ];
    }

    /**
     * @param int[] $tiers
     * @return string[]
     */
    public function validateThresholds(array $tiers = [1, 2, 3, 4]): array
    {
        $counts = $this->counts();
        $violations = [];
        foreach ($tiers as $t) {
            if ($t === 1 || $t === 2) {
                $min = $t === 1 ? self::MIN_PER_FEATURE_TIER1 : self::MIN_PER_FEATURE_TIER2;
                foreach (self::FEATURES as $feature) {
                    $have = $counts['by_tier_feature'][$t][$feature] ?? 0;
                    if ($have < $min) {
                        $violations[] = "Tier {$t} feature '{$feature}' has {$have} tests (minimum {$min} required).";
                    }
                }
            } elseif ($t === 3) {
                $have = $counts['by_tier'][3] ?? 0;
                if ($have < self::MIN_TIER3_TOTAL) {
                    $violations[] = "Tier 3 has {$have} tests (minimum " . self::MIN_TIER3_TOTAL . " required).";
                }
            } elseif ($t === 4) {
                $have = $counts['by_tier'][4] ?? 0;
                if ($have < self::MIN_TIER4_TOTAL) {
                    $violations[] = "Tier 4 has {$have} tests (minimum " . self::MIN_TIER4_TOTAL . " required).";
                }
            }
        }
        return $violations;
    }
}
